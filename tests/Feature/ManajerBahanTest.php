<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\DetailPesananBahan;
use App\Models\Menu;
use App\Models\PenyesuaianStok;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\StokMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajerBahanTest extends TestCase
{
    use RefreshDatabase;

    // Bahan tanpa stok dan relasi boleh dihapus oleh Manajer.
    public function test_manager_can_delete_unused_ingredient_with_no_stock(): void
    {
        $manager = $this->createManager();
        $bahan = Bahan::create([
            'nama_bahan' => 'Sirup lama',
            'satuan_dasar' => 'ml',
            'stok' => 0,
            'batas_minimum' => 0,
        ]);

        $this->actingAs($manager)
            ->get(route('manajer.bahan.index'))
            ->assertOk()
            ->assertSee(route('manajer.bahan.destroy', $bahan->id_bahan), false)
            ->assertSee('value="DELETE"', false)
            ->assertSeeText('Hapus');

        $this->delete(route('manajer.bahan.destroy', $bahan->id_bahan))
            ->assertRedirect(route('manajer.bahan.index'))
            ->assertSessionHas('success', 'Bahan berhasil dihapus.');

        $this->assertDatabaseMissing('bahans', ['id_bahan' => $bahan->id_bahan]);
    }

    // Snapshot penggunaan bahan pada struk tetap ada ketika data bahan dihapus.
    public function test_deleting_ingredient_keeps_order_usage_snapshot(): void
    {
        $manager = $this->createManager();
        $bahan = Bahan::create([
            'nama_bahan' => 'Sirup lama',
            'satuan_dasar' => 'ml',
            'stok' => 0,
            'batas_minimum' => 0,
        ]);
        $menu = Menu::create([
            'nama_menu' => 'Minuman lama',
            'kategori' => 'Minuman',
            'harga_jual' => 12000,
            'is_aktif' => true,
        ]);
        $pesanan = Pesanan::create([
            'id_user' => $manager->id_user,
            'no_meja' => 1,
            'metode_bayar' => 'Tunai',
            'status' => 'Selesai',
            'subtotal' => 12000,
            'service' => 600,
            'pajak' => 1260,
            'total' => 13860,
        ]);
        $detail = DetailPesanan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_menu' => $menu->id_menu,
            'jumlah' => 1,
            'harga_satuan' => 12000,
            'subtotal_item' => 12000,
        ]);
        $snapshot = DetailPesananBahan::create([
            'id_detail' => $detail->id_detail,
            'id_bahan' => $bahan->id_bahan,
            'nama_bahan' => $bahan->nama_bahan,
            'satuan_dasar' => $bahan->satuan_dasar,
            'jumlah_dipakai' => 30,
        ]);

        $this->actingAs($manager)
            ->from(route('manajer.bahan.index'))
            ->delete(route('manajer.bahan.destroy', $bahan->id_bahan))
            ->assertRedirect(route('manajer.bahan.index'))
            ->assertSessionHas('success', 'Bahan berhasil dihapus.');

        $this->assertDatabaseHas('detail_pesanan_bahans', [
            'id_detail_bahan' => $snapshot->id_detail_bahan,
            'id_bahan' => null,
            'nama_bahan' => 'Sirup lama',
            'satuan_dasar' => 'ml',
            'jumlah_dipakai' => 30,
        ]);
    }

    // Stok positif mencegah penghapusan agar saldo persediaan tidak hilang.
    public function test_manager_cannot_delete_ingredient_with_remaining_stock(): void
    {
        $manager = $this->createManager();
        $bahan = Bahan::create([
            'nama_bahan' => 'Biji kopi',
            'satuan_dasar' => 'g',
            'stok' => 10,
            'batas_minimum' => 0,
        ]);

        $this->actingAs($manager)
            ->from(route('manajer.bahan.index'))
            ->delete(route('manajer.bahan.destroy', $bahan->id_bahan))
            ->assertRedirect(route('manajer.bahan.index'))
            ->assertSessionHasErrors([
                'bahan' => 'Bahan masih memiliki stok. Habiskan atau sesuaikan stok sebelum menghapusnya.',
            ]);

        $this->assertDatabaseHas('bahans', [
            'id_bahan' => $bahan->id_bahan,
            'stok' => 10,
        ]);
    }

    // Bahan yang digunakan resep tidak dapat dihapus karena dibutuhkan menu.
    public function test_manager_cannot_delete_ingredient_used_by_a_recipe(): void
    {
        $manager = $this->createManager();
        $bahan = Bahan::create([
            'nama_bahan' => 'Susu',
            'satuan_dasar' => 'ml',
            'stok' => 0,
            'batas_minimum' => 0,
        ]);
        $menu = Menu::create([
            'nama_menu' => 'Kopi susu',
            'kategori' => 'Minuman',
            'harga_jual' => 15000,
            'is_aktif' => true,
        ]);
        $resep = Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 100,
        ]);

        $this->actingAs($manager)
            ->from(route('manajer.bahan.index'))
            ->delete(route('manajer.bahan.destroy', $bahan->id_bahan))
            ->assertRedirect(route('manajer.bahan.index'))
            ->assertSessionHasErrors([
                'bahan' => 'Bahan masih dipakai dalam resep atau memiliki riwayat stok, sehingga tidak dapat dihapus.',
            ]);

        $this->assertDatabaseHas('bahans', ['id_bahan' => $bahan->id_bahan]);
        $this->assertDatabaseHas('reseps', ['id_resep' => $resep->id_resep]);
    }

    // Riwayat pembelian tetap memiliki referensi ke bahan yang dicatat.
    public function test_manager_cannot_delete_ingredient_with_stock_history(): void
    {
        $manager = $this->createManager();
        $bahan = Bahan::create([
            'nama_bahan' => 'Gula',
            'satuan_dasar' => 'g',
            'stok' => 0,
            'batas_minimum' => 0,
        ]);
        StokMasuk::create([
            'id_bahan' => $bahan->id_bahan,
            'id_user' => $manager->id_user,
            'tanggal' => '2026-11-19',
            'jumlah' => 100,
        ]);

        $this->actingAs($manager)
            ->from(route('manajer.bahan.index'))
            ->delete(route('manajer.bahan.destroy', $bahan->id_bahan))
            ->assertRedirect(route('manajer.bahan.index'))
            ->assertSessionHasErrors([
                'bahan' => 'Bahan masih dipakai dalam resep atau memiliki riwayat stok, sehingga tidak dapat dihapus.',
            ]);

        $this->assertDatabaseHas('bahans', ['id_bahan' => $bahan->id_bahan]);
        $this->assertDatabaseHas('stok_masuks', ['id_bahan' => $bahan->id_bahan]);
    }

    // Riwayat penyesuaian juga melindungi bahan dari penghapusan.
    public function test_manager_cannot_delete_ingredient_with_stock_adjustment_history(): void
    {
        $manager = $this->createManager();
        $bahan = Bahan::create([
            'nama_bahan' => 'Teh',
            'satuan_dasar' => 'g',
            'stok' => 0,
            'batas_minimum' => 0,
        ]);
        PenyesuaianStok::create([
            'id_bahan' => $bahan->id_bahan,
            'id_user' => $manager->id_user,
            'jenis' => 'Opname',
            'perubahan' => 10,
            'alasan' => 'Koreksi stok',
        ]);

        $this->actingAs($manager)
            ->from(route('manajer.bahan.index'))
            ->delete(route('manajer.bahan.destroy', $bahan->id_bahan))
            ->assertRedirect(route('manajer.bahan.index'))
            ->assertSessionHasErrors([
                'bahan' => 'Bahan masih dipakai dalam resep atau memiliki riwayat stok, sehingga tidak dapat dihapus.',
            ]);

        $this->assertDatabaseHas('bahans', ['id_bahan' => $bahan->id_bahan]);
        $this->assertDatabaseHas('penyesuaian_stoks', ['id_bahan' => $bahan->id_bahan]);
    }

    // Middleware menolak permintaan penghapusan yang dilakukan Kasir.
    public function test_non_manager_cannot_delete_ingredient(): void
    {
        $cashier = User::create([
            'nama' => 'Kasir Pengujian',
            'username' => 'kasir-pengujian',
            'password' => 'password123',
            'role' => 'Kasir',
        ]);
        $bahan = Bahan::create([
            'nama_bahan' => 'Cokelat',
            'satuan_dasar' => 'g',
            'stok' => 0,
            'batas_minimum' => 0,
        ]);

        $this->actingAs($cashier)
            ->delete(route('manajer.bahan.destroy', $bahan->id_bahan))
            ->assertForbidden();

        $this->assertDatabaseHas('bahans', ['id_bahan' => $bahan->id_bahan]);
    }

    // Perubahan stok/batas tersimpan dan bahan di bawah ambang muncul pada laporan.
    public function test_manager_can_save_stock_and_minimum_and_see_low_stock(): void
    {
        $manager = $this->createManager();
        $bahan = Bahan::create([
            'nama_bahan' => 'Biji Kopi',
            'satuan_dasar' => 'g',
            'stok' => 75,
            'batas_minimum' => 50,
        ]);

        $this->actingAs($manager)
            ->from(route('manajer.bahan.index'))
            ->put(route('manajer.bahan.update', $bahan->id_bahan), [
                'nama_bahan' => 'Biji Kopi',
                'satuan_dasar' => 'g',
                'stok' => '49.99',
                'batas_minimum' => '50',
            ])
            ->assertRedirect(route('manajer.bahan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bahans', [
            'id_bahan' => $bahan->id_bahan,
            'stok' => '49.99',
            'batas_minimum' => '50',
        ]);

        $this->get(route('manajer.bahan.index'))
            ->assertOk()
            ->assertSeeText('Menipis')
            ->assertSeeText('49,99 g');

        $this->get(route('manajer.laporan.bahan-menipis'))
            ->assertOk()
            ->assertSeeText('Biji Kopi');
    }

    // Stok tepat sama dengan batas minimum bukan termasuk stok menipis.
    public function test_stock_equal_to_minimum_is_not_reported_as_low(): void
    {
        $manager = $this->createManager();
        Bahan::create([
            'nama_bahan' => 'Gula',
            'satuan_dasar' => 'g',
            'stok' => 50,
            'batas_minimum' => 50,
        ]);

        $this->actingAs($manager)
            ->get(route('manajer.laporan.bahan-menipis'))
            ->assertOk()
            ->assertDontSee('Gula');
    }

    private function createManager(): User
    {
        // Helper membuat aktor Manajer yang dipakai oleh skenario bahan.
        return User::create([
            'nama' => 'Manajer Pengujian',
            'username' => 'manajer-pengujian',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
    }
}
