<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_redirects_to_the_staff_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirectToRoute('login');
    }

    public function test_a_manager_can_log_in_and_open_the_ingredient_page(): void
    {
        User::create([
            'nama' => 'Manajer Test',
            'username' => 'manajer-test',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);

        $response = $this->post(route('login.post'), [
            'username' => 'manajer-test',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('manajer.bahan.index'));
        $this->get(route('manajer.bahan.index'))
            ->assertOk()
            ->assertSee('Kelola Bahan');
    }

    public function test_a_cashier_can_open_the_customer_password_reset_page(): void
    {
        $cashier = User::create([
            'nama' => 'Kasir Test',
            'username' => 'kasir-test',
            'password' => 'password123',
            'role' => 'Kasir',
        ]);

        $response = $this->actingAs($cashier)->get(route('kasir.reset-password'));

        $response->assertOk()
            ->assertSee('Cari Akun Pelanggan');
    }

    public function test_a_cashier_can_save_an_order_and_stock_is_deducted(): void
    {
        [$cashier, $menu, $bahan] = $this->createCashierMenuAndIngredient();

        $response = $this->actingAs($cashier)->post(route('kasir.pesanan.store'), [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [
                ['id_menu' => $menu->id_menu, 'jumlah' => 2],
            ],
        ]);

        $response->assertRedirect(route('kasir.pesanan.show', 1));
        $this->get(route('kasir.pesanan.show', 1))
            ->assertOk()
            ->assertSee('Cetak Struk')
            ->assertSee('Struk Pembayaran')
            ->assertSee('Rp 10.000');

        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => 1,
            'id_user' => $cashier->id_user,
            'subtotal' => 20000,
            'service' => 1000,
            'pajak' => 2100,
            'total' => 23100,
        ]);
        $this->assertDatabaseHas('detail_pesanans', [
            'id_pesanan' => 1,
            'id_menu' => $menu->id_menu,
            'jumlah' => 2,
            'harga_satuan' => 10000,
            'subtotal_item' => 20000,
        ]);
        $this->assertSame(80.0, (float) $bahan->fresh()->stok);
    }

    public function test_a_cashier_cannot_save_an_order_when_ingredient_stock_is_insufficient(): void
    {
        [$cashier, $menu, $bahan] = $this->createCashierMenuAndIngredient(5, 10);

        $response = $this->actingAs($cashier)->post(route('kasir.pesanan.store'), [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [
                ['id_menu' => $menu->id_menu, 'jumlah' => 1],
            ],
        ]);

        $response->assertSessionHasErrors('pesanan');
        $this->assertDatabaseCount('pesanans', 0);
        $this->assertSame(5.0, (float) $bahan->fresh()->stok);
    }

    public function test_a_cashier_can_only_advance_an_order_through_the_allowed_statuses(): void
    {
        [$cashier, $menu] = $this->createCashierMenuAndIngredient();
        $this->actingAs($cashier)->post(route('kasir.pesanan.store'), [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
        ]);
        $pesananId = 1;

        $this->get(route('kasir.pesanan.index'))
            ->assertOk()
            ->assertSee('Hapus')
            ->assertSee('Proses');

        $this->patch(route('kasir.pesanan.ubah-status', $pesananId))
            ->assertRedirect();
        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => $pesananId,
            'status' => 'Diproses',
        ]);

        $this->patch(route('kasir.pesanan.ubah-status', $pesananId))
            ->assertRedirect();
        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => $pesananId,
            'status' => 'Selesai',
        ]);

        $this->patch(route('kasir.pesanan.ubah-status', $pesananId))
            ->assertSessionHasErrors('status');
    }

    public function test_a_cashier_can_cancel_a_new_order_and_restore_ingredient_stock(): void
    {
        [$cashier, $menu, $bahan] = $this->createCashierMenuAndIngredient();
        $this->actingAs($cashier)->post(route('kasir.pesanan.store'), [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 2]],
        ]);
        $this->assertSame(80.0, (float) $bahan->fresh()->stok);

        $this->patch(route('kasir.pesanan.batalkan', 1))
            ->assertRedirect();

        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => 1,
            'status' => 'Dibatalkan',
        ]);
        $this->assertSame(100.0, (float) $bahan->fresh()->stok);

        $this->patch(route('kasir.pesanan.batalkan', 1))
            ->assertSessionHasErrors('status');
        $this->assertSame(100.0, (float) $bahan->fresh()->stok);
    }

    public function test_a_cashier_can_edit_an_active_order_and_stock_is_reconciled(): void
    {
        [$cashier, $menu, $bahan] = $this->createCashierMenuAndIngredient();
        $this->actingAs($cashier)->post(route('kasir.pesanan.store'), [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 2]],
        ]);
        Resep::where('id_menu', $menu->id_menu)->update(['takaran' => 5]);

        $this->get(route('kasir.pesanan.edit', 1))
            ->assertOk()
            ->assertSee('Edit Pesanan');

        $this->put(route('kasir.pesanan.update', 1), [
            'no_meja' => 6,
            'metode_bayar' => 'QRIS',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 3]],
        ])->assertRedirect(route('kasir.pesanan.show', 1));

        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => 1,
            'no_meja' => 6,
            'metode_bayar' => 'QRIS',
            'subtotal' => 30000,
            'service' => 1500,
            'pajak' => 3150,
            'total' => 34650,
            'status' => 'Baru',
        ]);
        $this->assertDatabaseHas('detail_pesanans', [
            'id_pesanan' => 1,
            'id_menu' => $menu->id_menu,
            'jumlah' => 3,
            'harga_satuan' => 10000,
        ]);
        $this->assertDatabaseHas('detail_pesanan_bahans', [
            'id_bahan' => $bahan->id_bahan,
            'jumlah_dipakai' => 15,
        ]);
        $this->assertSame(85.0, (float) $bahan->fresh()->stok);
    }

    public function test_failed_order_edit_rolls_back_old_stock_and_order_details(): void
    {
        [$cashier, $menu, $bahan] = $this->createCashierMenuAndIngredient();
        $this->actingAs($cashier)->post(route('kasir.pesanan.store'), [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 2]],
        ]);

        $this->put(route('kasir.pesanan.update', 1), [
            'no_meja' => 6,
            'metode_bayar' => 'QRIS',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 11]],
        ])->assertSessionHasErrors('pesanan');

        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => 1,
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'status' => 'Baru',
        ]);
        $this->assertDatabaseHas('detail_pesanans', [
            'id_pesanan' => 1,
            'jumlah' => 2,
        ]);
        $this->assertSame(80.0, (float) $bahan->fresh()->stok);
    }

    public function test_a_cashier_can_hapus_a_processed_order_with_a_confirmation_warning_and_restore_stock(): void
    {
        [$cashier, $menu, $bahan] = $this->createCashierMenuAndIngredient();
        $this->actingAs($cashier)->post(route('kasir.pesanan.store'), [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 2]],
        ]);
        Resep::where('id_menu', $menu->id_menu)->update(['takaran' => 30]);
        $this->patch(route('kasir.pesanan.ubah-status', 1));
        $this->assertSame(80.0, (float) $bahan->fresh()->stok);

        $this->get(route('kasir.pesanan.index'))
            ->assertSee('Hapus')
            ->assertSee('confirm(');

        $this->patch(route('kasir.pesanan.batalkan', 1))
            ->assertRedirect();

        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => 1,
            'status' => 'Dibatalkan',
        ]);
        $this->assertSame(100.0, (float) $bahan->fresh()->stok);
    }

    public function test_a_manager_cannot_open_cashier_order_crud_routes(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Test',
            'username' => 'manajer-crud-test',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);

        $this->actingAs($manager)
            ->get(route('kasir.pesanan.index'))
            ->assertForbidden();
    }

    private function createCashierMenuAndIngredient(float $stock = 100, float $takaran = 10): array
    {
        $cashier = User::create([
            'nama' => 'Kasir Test',
            'username' => 'kasir-test',
            'password' => 'password123',
            'role' => 'Kasir',
        ]);

        $bahan = Bahan::create([
            'nama_bahan' => 'Biji Kopi',
            'satuan_dasar' => 'g',
            'stok' => $stock,
            'batas_minimum' => 0,
            'harga_per_satuan' => 100,
        ]);

        $menu = Menu::create([
            'nama_menu' => 'Americano',
            'kategori' => 'Kopi',
            'harga_jual' => 10000,
            'is_aktif' => true,
        ]);

        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => $takaran,
        ]);

        return [$cashier, $menu, $bahan];
    }
}
