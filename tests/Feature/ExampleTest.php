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

    public function test_a_manager_can_open_the_management_and_reporting_pages(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Pages',
            'username' => 'manajer-pages',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);

        $this->actingAs($manager);
        foreach ([
            'akun.password',
            'manajer.menu.index',
            'manajer.resep.index',
            'manajer.stok-masuk.index',
            'manajer.laporan.penjualan',
            'manajer.laporan.bahan-menipis',
            'manajer.laporan.margin',
            'manajer.harga-bahan',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $this->post(route('manajer.menu.store'), [
            'nama_menu' => 'Kopi Uji',
            'kategori' => 'Kopi',
            'harga_jual' => 15000,
            'is_aktif' => 1,
        ])->assertRedirect();
        $menu = Menu::where('nama_menu', 'Kopi Uji')->firstOrFail();
        $bahan = Bahan::create([
            'nama_bahan' => 'Biji Uji',
            'satuan_dasar' => 'g',
            'stok' => 100,
            'batas_minimum' => 0,
            'harga_per_satuan' => 100,
        ]);
        $this->post(route('manajer.resep.store'), [
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 18,
        ])->assertRedirect();
        $this->assertDatabaseHas('reseps', [
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 18,
        ]);

        $this->patch(route('manajer.menu.toggle', $menu->id_menu))->assertRedirect();
        $this->assertFalse($menu->fresh()->is_aktif);
    }

    public function test_manager_material_page_warns_when_stock_is_at_or_below_minimum(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Stock Alert',
            'username' => 'manajer-stock-alert',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        Bahan::create([
            'nama_bahan' => 'Bahan Hampir Habis',
            'satuan_dasar' => 'pcs',
            'stok' => 2,
            'batas_minimum' => 2,
            'harga_per_satuan' => 500,
        ]);

        $this->actingAs($manager)
            ->get(route('manajer.bahan.index'))
            ->assertOk()
            ->assertSee('bahan menipis atau habis')
            ->assertSee('Bahan Hampir Habis');
    }

    public function test_manager_purchase_entry_increases_stock_and_records_expense(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Purchase',
            'username' => 'manajer-purchase',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $bahan = Bahan::create([
            'nama_bahan' => 'Susu untuk pembelian',
            'satuan_dasar' => 'ml',
            'stok' => 100,
            'batas_minimum' => 50,
            'harga_per_satuan' => 10,
        ]);

        $this->actingAs($manager)->post(route('manajer.stok-masuk.store'), [
            'tanggal' => '2026-11-17',
            'id_bahan' => $bahan->id_bahan,
            'jumlah' => 250,
            'harga_satuan_beli' => 12,
            'catatan' => 'Invoice supplier 123',
        ])->assertRedirect();

        $this->assertSame(350.0, (float) $bahan->fresh()->stok);
        $this->assertDatabaseHas('stok_masuks', [
            'id_bahan' => $bahan->id_bahan,
            'id_user' => $manager->id_user,
            'total_pengeluaran' => 3000,
            'catatan' => 'Invoice supplier 123',
        ]);
        $this->get(route('manajer.stok-masuk.index'))
            ->assertOk()
            ->assertSee('Invoice supplier 123');
    }

    public function test_supplier_outage_keeps_the_last_saved_ingredient_price(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Supplier',
            'username' => 'manajer-supplier',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $updatedAt = now()->subDay()->startOfSecond();
        $bahan = Bahan::create([
            'nama_bahan' => 'Kopi Supplier',
            'satuan_dasar' => 'g',
            'stok' => 100,
            'batas_minimum' => 10,
            'harga_per_satuan' => 180,
            'harga_diperbarui_pada' => $updatedAt,
        ]);
        config(['services.supplier.url' => null]);

        $this->actingAs($manager)
            ->post(route('manajer.harga-bahan.sinkron'))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertSame(180.0, (float) $bahan->fresh()->harga_per_satuan);
        $this->assertEquals($updatedAt, $bahan->fresh()->harga_diperbarui_pada);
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

    public function test_customer_can_login_browse_menu_and_place_an_order_without_recipe_details(): void
    {
        $customer = User::create([
            'nama' => 'Pelanggan Mobile',
            'no_hp' => '081111111111',
            'password' => 'password123',
            'role' => 'Pelanggan',
        ]);
        $bahan = Bahan::create([
            'nama_bahan' => 'Biji rahasia resep',
            'satuan_dasar' => 'g',
            'stok' => 100,
            'batas_minimum' => 0,
            'harga_per_satuan' => 100,
        ]);
        $menu = Menu::create([
            'nama_menu' => 'Latte Mobile',
            'kategori' => 'Kopi',
            'harga_jual' => 20000,
            'is_aktif' => true,
        ]);
        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 18,
        ]);

        $this->get(route('pelanggan.login'))
            ->assertOk()
            ->assertSee(route('pelanggan.login.post'));
        $this->actingAs($customer)
            ->get(route('pelanggan.menu'))
            ->assertOk()
            ->assertSee('Latte Mobile')
            ->assertDontSee('Biji rahasia resep')
            ->assertDontSee('HPP')
            ->assertDontSee('Margin');

        $this->post(route('pelanggan.pesanan.store'), [
            'no_meja' => 2,
            'metode_bayar' => 'QRIS',
            'items' => [[
                'id_menu' => $menu->id_menu,
                'jumlah' => 1,
            ]],
        ])->assertRedirect(route('pelanggan.pesanan.show', 1));

        $this->get(route('pelanggan.pesanan.show', 1))
            ->assertOk()
            ->assertSee('Service charge')
            ->assertSee('Pajak')
            ->assertSee('Rp 20.000');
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

    public function test_a_cashier_cannot_cancel_a_processed_order_or_restore_its_stock(): void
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
            ->assertDontSee('Hapus')
            ->assertDontSee('confirm(');

        $this->patch(route('kasir.pesanan.batalkan', 1))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => 1,
            'status' => 'Diproses',
        ]);
        $this->assertSame(80.0, (float) $bahan->fresh()->stok);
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
