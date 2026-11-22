<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananSizeAndPromoTest extends TestCase
{
    use RefreshDatabase;

    // Ukuran Large menambah harga dan mengalikan hanya resep berbasis berat/volume.
    public function test_large_beverages_add_five_thousand_and_scale_only_gram_and_milliliter_recipes(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(13, 0));
        $kasir = $this->makeUser('Kasir');
        $menu = Menu::create([
            'nama_menu' => 'Latte Senja',
            'kategori' => 'Minuman',
            'harga_jual' => 10000,
            'is_aktif' => true,
        ]);
        $kopi = $this->makeBahan('Kopi', 'g');
        $susu = $this->makeBahan('Susu', 'ml');
        $gelas = $this->makeBahan('Gelas', 'pcs');

        Resep::create(['id_menu' => $menu->id_menu, 'id_bahan' => $kopi->id_bahan, 'takaran' => 10]);
        Resep::create(['id_menu' => $menu->id_menu, 'id_bahan' => $susu->id_bahan, 'takaran' => 20]);
        Resep::create(['id_menu' => $menu->id_menu, 'id_bahan' => $gelas->id_bahan, 'takaran' => 1]);

        $this->actingAs($kasir)
            ->get(route('kasir.pesanan.create'))
            ->assertOk()
            ->assertSeeText('Ukuran Minuman')
            ->assertSeeText('Large (+Rp 5.000)');

        $response = $this->post(route('kasir.pesanan.store'), [
            'no_meja' => 1,
            'metode_bayar' => 'Tunai',
            'items' => [[
                'id_menu' => $menu->id_menu,
                'jumlah' => 1,
                'ukuran' => 'Large',
            ]],
        ]);

        $pesanan = Pesanan::firstOrFail();
        $response->assertRedirect(route('kasir.pesanan.show', $pesanan->id_pesanan));

        $detail = DetailPesanan::firstOrFail();
        $this->assertSame('Large', $detail->ukuran);
        $this->assertSame(15000.0, (float) $detail->harga_satuan);
        $this->assertSame(85.0, (float) $kopi->fresh()->stok);
        $this->assertSame(70.0, (float) $susu->fresh()->stok);
        $this->assertSame(99.0, (float) $gelas->fresh()->stok);

        $this->assertDatabaseHas('detail_pesanan_bahans', [
            'id_detail' => $detail->id_detail,
            'id_bahan' => $kopi->id_bahan,
            'jumlah_dipakai' => '15.00',
        ]);
        $this->assertDatabaseHas('detail_pesanan_bahans', [
            'id_detail' => $detail->id_detail,
            'id_bahan' => $susu->id_bahan,
            'jumlah_dipakai' => '30.00',
        ]);
        $this->assertDatabaseHas('detail_pesanan_bahans', [
            'id_detail' => $detail->id_detail,
            'id_bahan' => $gelas->id_bahan,
            'jumlah_dipakai' => '1.00',
        ]);
    }

    // Happy Hour hanya memotong minuman; service dan pajak dihitung setelah diskon.
    public function test_happy_hour_discounts_only_beverages_and_calculates_fees_after_discount(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(15, 0));
        $kasir = $this->makeUser('Kasir');
        $manajer = $this->makeUser('Manajer');
        $minuman = $this->makeMenuWithIngredient('Kopi Susu', 'Minuman', 20000);
        $makanan = $this->makeMenuWithIngredient('Roti Bakar', 'Makanan', 10000);

        $response = $this->actingAs($kasir)->post(route('kasir.pesanan.store'), [
            'no_meja' => 2,
            'metode_bayar' => 'QRIS',
            'items' => [
                ['id_menu' => $minuman->id_menu, 'jumlah' => 1, 'ukuran' => 'Regular'],
                ['id_menu' => $makanan->id_menu, 'jumlah' => 1],
            ],
        ]);

        $pesanan = Pesanan::firstOrFail();
        $response->assertRedirect(route('kasir.pesanan.show', $pesanan->id_pesanan));
        $this->assertSame(30000.0, (float) $pesanan->subtotal);
        $this->assertSame(4000.0, (float) $pesanan->diskon);
        $this->assertSame(1300.0, (float) $pesanan->service);
        $this->assertSame(2600.0, (float) $pesanan->pajak);
        $this->assertSame(29900.0, (float) $pesanan->total);

        $this->actingAs($manajer)
            ->get(route('manajer.laporan.penjualan', [
                'dari' => now()->toDateString(),
                'sampai' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSeeText('Rp 16.000')
            ->assertSeeText('Rp 10.000');
    }

    // Uji batas waktu promo: pukul 14.00 dan 15.59 termasuk, pukul 16.00 tidak.
    public function test_happy_hour_includes_fourteen_and_excludes_sixteen(): void
    {
        $kasir = $this->makeUser('Kasir');
        $menu = $this->makeMenuWithIngredient('Americano', 'Minuman', 20000);

        foreach ([
            ['time' => '14:00', 'discount' => 4000.0],
            ['time' => '15:59', 'discount' => 4000.0],
            ['time' => '16:00', 'discount' => 0.0],
        ] as $case) {
            $this->travelTo(now('Asia/Jakarta')->setTime(...array_map('intval', explode(':', $case['time']))));

            $this->actingAs($kasir)->post(route('kasir.pesanan.store'), [
                'no_meja' => 3,
                'metode_bayar' => 'Tunai',
                'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
            ])->assertRedirect();

            $this->assertSame($case['discount'], (float) Pesanan::latest('id_pesanan')->value('diskon'));
        }
    }

    // Kelayakan promo edit mengikuti waktu pesanan dibuat, bukan waktu diedit.
    public function test_edit_keeps_happy_hour_eligibility_from_the_order_creation_time(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(15, 0));
        $kasir = $this->makeUser('Kasir');
        $menu = $this->makeMenuWithIngredient('Mocha', 'Minuman', 10000);

        $this->actingAs($kasir)->post(route('kasir.pesanan.store'), [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
        ])->assertRedirect();

        $pesanan = Pesanan::firstOrFail();
        $this->travelTo(now('Asia/Jakarta')->setTime(17, 0));

        $this->put(route('kasir.pesanan.update', $pesanan->id_pesanan), [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1, 'ukuran' => 'Large']],
        ])->assertRedirect(route('kasir.pesanan.show', $pesanan->id_pesanan));

        $this->assertSame(15000.0, (float) $pesanan->fresh()->subtotal);
        $this->assertSame(3000.0, (float) $pesanan->fresh()->diskon);
        $this->assertSame(13800.0, (float) $pesanan->fresh()->total);
        $this->assertSame(98.5, (float) Bahan::firstOrFail()->stok);
    }

    // Pilihan Large ditolak untuk kategori selain minuman.
    public function test_large_is_rejected_for_non_beverage_menus(): void
    {
        $kasir = $this->makeUser('Kasir');
        $menu = $this->makeMenuWithIngredient('Roti Bakar', 'Makanan', 10000);

        $this->actingAs($kasir)
            ->from(route('kasir.pesanan.create'))
            ->post(route('kasir.pesanan.store'), [
                'no_meja' => 5,
                'metode_bayar' => 'Tunai',
                'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1, 'ukuran' => 'Large']],
            ])
            ->assertRedirect(route('kasir.pesanan.create'))
            ->assertSessionHasErrors('pesanan');

        $this->assertDatabaseCount('pesanans', 0);
    }

    private function makeUser(string $role): User
    {
        // Membuat pengguna test dengan role yang dipakai pada permintaan pesanan.
        return User::create([
            'nama' => "{$role} Pengujian",
            'username' => strtolower($role).'-'.fake()->unique()->numerify('####'),
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function makeBahan(string $nama, string $satuan): Bahan
    {
        // Membuat bahan dengan stok cukup agar pengujian fokus pada ukuran/promo.
        return Bahan::factory()->create([
            'nama_bahan' => $nama,
            'satuan_dasar' => $satuan,
            'stok' => 100,
            'batas_minimum' => 0,
        ]);
    }

    private function makeMenuWithIngredient(string $nama, string $kategori, float $harga): Menu
    {
        // Menyiapkan menu dengan satu bahan resep untuk permintaan pesanan yang valid.
        $menu = Menu::create([
            'nama_menu' => $nama,
            'kategori' => $kategori,
            'harga_jual' => $harga,
            'is_aktif' => true,
        ]);
        $bahan = $this->makeBahan("Bahan {$nama}", 'g');

        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 1,
        ]);

        return $menu;
    }
}
