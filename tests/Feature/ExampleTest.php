<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    // Memastikan alamat utama mengarahkan pengunjung ke form login staf.
    public function test_the_homepage_redirects_to_the_staff_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirectToRoute('login');
    }

    // Menguji login Manajer, arah redirect, dan halaman bahan setelah autentikasi.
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
            ->assertSee('data-confirm="Yakin ingin keluar dari akun Anda?"', false)
            ->assertSee('Kelola Bahan');
    }

    // Setiap role diarahkan ke beranda yang sesuai, termasuk pelanggan wajib ganti sandi.
    public function test_authenticated_users_are_redirected_to_their_role_home_from_login(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Redirect',
            'username' => 'manajer-redirect',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $cashier = User::create([
            'nama' => 'Kasir Redirect',
            'username' => 'kasir-redirect',
            'password' => 'password123',
            'role' => 'Kasir',
        ]);
        $customer = User::create([
            'nama' => 'Pelanggan Redirect',
            'no_hp' => '081234567890',
            'password' => 'password123',
            'role' => 'Pelanggan',
        ]);
        $customerMustChangePassword = User::create([
            'nama' => 'Pelanggan Ganti Password',
            'no_hp' => '081234567891',
            'password' => 'password123',
            'role' => 'Pelanggan',
            'wajib_ganti_password' => true,
        ]);

        $this->actingAs($manager)
            ->get(route('login'))
            ->assertRedirect(route('manajer.bahan.index'));
        $this->actingAs($cashier)
            ->get(route('login'))
            ->assertRedirect(route('kasir.pesanan.create'));
        $this->actingAs($customer)
            ->get(route('login'))
            ->assertRedirect(route('pelanggan.menu'));
        $this->actingAs($customerMustChangePassword)
            ->get(route('login'))
            ->assertRedirect(route('pelanggan.ganti-password'));
    }

    // Memastikan form login kedua role menampilkan logo dan kontrol sandi.
    public function test_staff_and_customer_login_pages_have_password_toggles_and_the_brand_logo(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-password-toggle', false)
            ->assertSee('images/kedai-kopi-senja.png');

        $this->get(route('pelanggan.login'))
            ->assertOk()
            ->assertSee('data-password-toggle', false)
            ->assertSee('images/kedai-kopi-senja.png');
    }

    // Struk dapat dicetak tetapi tidak membocorkan nama Kasir pembuat transaksi.
    public function test_cashier_can_print_a_receipt_without_showing_the_cashier_name(): void
    {
        $cashier = User::create([
            'nama' => 'Kasir',
            'username' => 'kasir-struk',
            'password' => 'password123',
            'role' => 'Kasir',
        ]);
        $menu = Menu::create([
            'nama_menu' => 'Kopi Senja',
            'kategori' => 'Kopi',
            'harga_jual' => 18000,
            'is_aktif' => true,
        ]);
        $pesanan = Pesanan::create([
            'id_user' => $cashier->id_user,
            'no_meja' => 2,
            'metode_bayar' => 'Tunai',
            'status' => 'Selesai',
            'subtotal' => 18000,
            'service' => 900,
            'pajak' => 1800,
            'total' => 19800,
        ]);
        DetailPesanan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_menu' => $menu->id_menu,
            'jumlah' => 1,
            'harga_satuan' => 18000,
            'subtotal_item' => 18000,
        ]);

        $this->actingAs($cashier)
            ->get(route('kasir.pesanan.show', $pesanan->id_pesanan))
            ->assertOk()
            ->assertSee('onclick="window.print()"', false)
            ->assertSee('id="printable-receipt"', false)
            ->assertSee('position: absolute', false)
            ->assertDontSee('<div><span>Kasir</span>', false);
    }

    // Menu Manajer dan laporan utamanya hanya dapat dibuka melalui akun yang sesuai.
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
        $bahan->update(['stok' => 0]);
        $this->patch(route('manajer.menu.toggle', $menu->id_menu))->assertRedirect();
        $this->get(route('manajer.menu.index'))
            ->assertOk()
            ->assertSee('Habis');
    }

    // Bahan di bawah batas minimum ditandai pada halaman pengelolaan.
    public function test_manager_material_page_warns_when_stock_is_below_minimum(): void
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
            'stok' => 49,
            'batas_minimum' => 50,
            'harga_per_satuan' => 500,
        ]);

        $this->actingAs($manager)
            ->get(route('manajer.bahan.index'))
            ->assertOk()
            ->assertSee('bahan menipis atau habis')
            ->assertSee('Bahan Hampir Habis');
    }

    // Perubahan batas minimum tersimpan dan nama bahan dinormalisasi saat mengecek duplikasi.
    public function test_manager_can_change_material_minimum_and_duplicate_names_are_rejected_after_normalization(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Bahan',
            'username' => 'manajer-bahan',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $bahan = Bahan::create([
            'nama_bahan' => 'Susu UHT',
            'satuan_dasar' => 'ml',
            'stok' => 10,
            'batas_minimum' => 5,
            'harga_per_satuan' => 18,
        ]);

        $this->actingAs($manager)->post(route('manajer.bahan.store'), [
            'nama_bahan' => ' susu uht ',
            'satuan_dasar' => 'ml',
            'batas_minimum' => 0,
        ])->assertSessionHasErrors('nama_bahan');
        $this->assertDatabaseCount('bahans', 1);

        $this->put(route('manajer.bahan.update', $bahan->id_bahan), [
            'nama_bahan' => 'Susu UHT',
            'satuan_dasar' => 'ml',
            'stok' => 9,
            'batas_minimum' => 10,
        ])->assertRedirect();
        $this->assertSame(10.0, (float) $bahan->fresh()->batas_minimum);

        $this->get(route('manajer.bahan.index'))
            ->assertOk()
            ->assertSee('Susu UHT')
            ->assertSee('bahan menipis atau habis');
        $this->get(route('manajer.laporan.bahan-menipis'))
            ->assertOk()
            ->assertSee('Susu UHT');

        $this->put(route('manajer.bahan.update', $bahan->id_bahan), [
            'nama_bahan' => 'Susu UHT',
            'satuan_dasar' => 'ml',
            'stok' => 9,
            'batas_minimum' => 9,
        ])->assertRedirect();
        $this->assertSame(9.0, (float) $bahan->fresh()->batas_minimum);
        $this->get(route('manajer.bahan.index'))
            ->assertOk()
            ->assertDontSee('bahan menipis atau habis');
    }

    // Pembelian menambah saldo stok sekaligus mencatat harga dan pengeluaran.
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

    // Gangguan koneksi supplier tidak mengganti harga lokal terakhir.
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

    // Respons error supplier menampilkan fallback dan waktu pembaruan harga terakhir.
    public function test_supplier_server_error_falls_back_to_the_last_price_and_shows_its_date(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Supplier Offline',
            'username' => 'manajer-supplier-offline',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $updatedAt = now()->subDays(2)->startOfSecond();
        $bahan = Bahan::create([
            'nama_bahan' => 'Gula Supplier',
            'satuan_dasar' => 'g',
            'stok' => 100,
            'batas_minimum' => 10,
            'harga_per_satuan' => 25,
            'harga_diperbarui_pada' => $updatedAt,
        ]);
        config([
            'services.supplier.url' => 'https://supplier.test/kafe',
            'services.supplier.key' => 'supplier-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://supplier.test/kafe/harga-bahan' => Http::response([], 503)]);

        $this->actingAs($manager)
            ->post(route('manajer.harga-bahan.sinkron'))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertStringContainsString($updatedAt->format('d M Y'), session('warning'));
        $this->assertSame(25.0, (float) $bahan->fresh()->harga_per_satuan);
        $this->assertEquals($updatedAt, $bahan->fresh()->harga_diperbarui_pada);
    }

    public function test_supplier_unauthorized_response_keeps_the_last_saved_price(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Supplier 401',
            'username' => 'manajer-supplier-401',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $updatedAt = now()->subDay()->startOfSecond();
        $bahan = Bahan::create([
            'nama_bahan' => 'Susu Supplier',
            'satuan_dasar' => 'ml',
            'stok' => 100,
            'batas_minimum' => 10,
            'harga_per_satuan' => 18.54,
            'harga_diperbarui_pada' => $updatedAt,
        ]);
        config([
            'services.supplier.url' => 'https://supplier.test/kafe',
            'services.supplier.key' => 'supplier-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://supplier.test/kafe/harga-bahan' => Http::response(['error' => 'API key tidak valid'], 401)]);

        $this->actingAs($manager)
            ->post(route('manajer.harga-bahan.sinkron'))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertSame(18.54, (float) $bahan->fresh()->harga_per_satuan);
        $this->assertEquals($updatedAt, $bahan->fresh()->harga_diperbarui_pada);
    }

    public function test_invalid_supplier_payload_keeps_the_last_saved_price(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Supplier Invalid',
            'username' => 'manajer-supplier-invalid',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $updatedAt = now()->subDay()->startOfSecond();
        $bahan = Bahan::create([
            'nama_bahan' => 'Teh Supplier',
            'satuan_dasar' => 'g',
            'stok' => 100,
            'batas_minimum' => 10,
            'harga_per_satuan' => 42,
            'harga_diperbarui_pada' => $updatedAt,
        ]);
        config([
            'services.supplier.url' => 'https://supplier.test/kafe',
            'services.supplier.key' => 'supplier-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://supplier.test/kafe/harga-bahan' => Http::response(['data' => []])]);

        $this->actingAs($manager)
            ->post(route('manajer.harga-bahan.sinkron'))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertSame(42.0, (float) $bahan->fresh()->harga_per_satuan);
        $this->assertEquals($updatedAt, $bahan->fresh()->harga_diperbarui_pada);
    }

    public function test_supplier_connection_failure_keeps_the_last_saved_price(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Supplier Timeout',
            'username' => 'manajer-supplier-timeout',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $bahan = Bahan::create([
            'nama_bahan' => 'Kakao Supplier',
            'satuan_dasar' => 'g',
            'stok' => 100,
            'batas_minimum' => 10,
            'harga_per_satuan' => 75,
            'harga_diperbarui_pada' => now()->subDay(),
        ]);
        config([
            'services.supplier.url' => 'https://supplier.test/kafe',
            'services.supplier.key' => 'supplier-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://supplier.test/kafe/harga-bahan' => Http::failedConnection()]);

        $this->actingAs($manager)
            ->post(route('manajer.harga-bahan.sinkron'))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertSame(75.0, (float) $bahan->fresh()->harga_per_satuan);
    }

    // Permintaan supplier memakai API key dan menyimpan harga bahan yang cocok.
    public function test_supplier_sync_sends_api_key_and_saves_matching_prices_and_update_time(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Supplier Update',
            'username' => 'manajer-supplier-update',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $bahan = Bahan::create([
            'kode_bahan' => 'BHN-001',
            'nama_bahan' => 'Kopi Supplier',
            'satuan_dasar' => 'g',
            'stok' => 100,
            'batas_minimum' => 10,
            'harga_per_satuan' => 180,
        ]);
        config([
            'services.supplier.url' => 'https://supplier.test/kafe',
            'services.supplier.key' => 'supplier-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://supplier.test/kafe/harga-bahan' => Http::response([
                'diperbarui' => '2026-11-01',
                'data' => [
                    [
                        'kode' => 'BHN-001',
                        'nama' => 'Kopi Supplier',
                        'satuan_dasar' => 'g',
                        'harga_per_satuan' => 225,
                    ],
                    [
                        'kode' => 'BHN-999',
                        'nama' => 'Bahan tidak dikenal',
                        'satuan_dasar' => 'g',
                        'harga_per_satuan' => 1,
                    ],
                ],
            ]),
        ]);

        $this->actingAs($manager)
            ->post(route('manajer.harga-bahan.sinkron'))
            ->assertRedirect()
            ->assertSessionHas('success');

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://supplier.test/kafe/harga-bahan'
            && $request->hasHeader('X-API-Key', 'supplier-secret'));
        $this->assertSame(225.0, (float) $bahan->fresh()->harga_per_satuan);
        $this->assertSame('2026-11-01', $bahan->fresh()->harga_diperbarui_pada->toDateString());
        $this->get(route('manajer.harga-bahan'))
            ->assertOk()
            ->assertSee('Kopi Supplier')
            ->assertSee('01/11/2026');
    }

    // Kasir dapat membuka fitur pencarian akun pelanggan untuk proses reset sandi.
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

    // Pelanggan masuk, melihat menu, dan membuat pesanan melalui halaman yang tersedia.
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

    // Pesanan Kasir tersimpan bersama rincian dan mengurangi stok berdasarkan resep.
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
            'pajak' => 2000,
            'total' => 23000,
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

    // Stok bahan yang kurang menghentikan transaksi dan menampilkan pesan validasi.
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

    // Kebutuhan bahan yang sama dijumlahkan lintas menu sebelum stok dikurangi.
    public function test_order_deduction_aggregates_shared_ingredients_across_multiple_items(): void
    {
        [$cashier, $menuPertama, $bahanBersama] = $this->createCashierMenuAndIngredient(34, 10);
        $menuKedua = Menu::create([
            'nama_menu' => 'Latte Gabungan',
            'kategori' => 'Kopi',
            'harga_jual' => 12000,
            'is_aktif' => true,
        ]);
        $bahanLain = Bahan::create([
            'nama_bahan' => 'Susu untuk Latte Gabungan',
            'satuan_dasar' => 'ml',
            'stok' => 20,
            'batas_minimum' => 0,
            'harga_per_satuan' => 18,
        ]);
        Resep::create([
            'id_menu' => $menuKedua->id_menu,
            'id_bahan' => $bahanBersama->id_bahan,
            'takaran' => 15,
        ]);
        Resep::create([
            'id_menu' => $menuKedua->id_menu,
            'id_bahan' => $bahanLain->id_bahan,
            'takaran' => 3,
        ]);
        $payload = [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [
                ['id_menu' => $menuPertama->id_menu, 'jumlah' => 2],
                ['id_menu' => $menuKedua->id_menu, 'jumlah' => 1],
            ],
        ];

        $failedOrder = $this->actingAs($cashier)->post(route('kasir.pesanan.store'), $payload);
        $failedOrder->assertSessionHasErrors('pesanan');
        $this->assertStringContainsString('dibutuhkan 35 g', session('errors')->first('pesanan'));
        $this->assertDatabaseCount('pesanans', 0);
        $this->assertSame(34.0, (float) $bahanBersama->fresh()->stok);
        $this->assertSame(20.0, (float) $bahanLain->fresh()->stok);

        $bahanBersama->update(['stok' => 40]);
        $this->post(route('kasir.pesanan.store'), $payload)
            ->assertRedirect(route('kasir.pesanan.show', 1));

        $this->assertDatabaseCount('detail_pesanans', 2);
        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => 1,
            'subtotal' => 32000,
            'service' => 1600,
            'pajak' => 3200,
            'total' => 36800,
        ]);
        $this->assertSame(5.0, (float) $bahanBersama->fresh()->stok);
        $this->assertSame(17.0, (float) $bahanLain->fresh()->stok);
    }

    // Menu tanpa resep, nonaktif, atau kekurangan stok tidak dapat dipesan.
    public function test_menus_without_a_recipe_inactive_or_out_of_stock_are_not_orderable(): void
    {
        [$cashier, $menuHabis, $bahan] = $this->createCashierMenuAndIngredient(0, 10);
        $menuTanpaResep = Menu::create([
            'nama_menu' => 'Menu Tanpa Resep',
            'kategori' => 'Kopi',
            'harga_jual' => 12000,
            'is_aktif' => true,
        ]);
        $menuNonaktif = Menu::create([
            'nama_menu' => 'Menu Nonaktif',
            'kategori' => 'Kopi',
            'harga_jual' => 12000,
            'is_aktif' => false,
        ]);
        Resep::create([
            'id_menu' => $menuNonaktif->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 1,
        ]);

        $this->actingAs($cashier)->get(route('kasir.menu.index'))
            ->assertOk()
            ->assertSee('Menu Tanpa Resep')
            ->assertSee('Menu Nonaktif')
            ->assertSee('Habis')
            ->assertDontSee('Biji Kopi')
            ->assertDontSee('HPP')
            ->assertDontSee('Margin');

        foreach ([
            [$menuHabis, 'Stok Biji Kopi tidak cukup'],
            [$menuTanpaResep, 'belum memiliki resep'],
            [$menuNonaktif, 'tidak tersedia'],
        ] as [$menu, $error]) {
            $response = $this->post(route('kasir.pesanan.store'), [
                'no_meja' => 2,
                'metode_bayar' => 'QRIS',
                'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
            ]);
            $response->assertSessionHasErrors('pesanan');
            $this->assertStringContainsString($error, session('errors')->first('pesanan'));
        }

        $this->assertDatabaseCount('pesanans', 0);
    }

    // Harga struk dan laporan memakai nilai transaksi saat itu, bukan harga katalog terbaru.
    public function test_historical_receipt_and_sales_report_keep_the_price_saved_when_ordered(): void
    {
        [$cashier, $menu] = $this->createCashierMenuAndIngredient();
        $this->actingAs($cashier)->post(route('kasir.pesanan.store'), [
            'no_meja' => 4,
            'metode_bayar' => 'Tunai',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 2]],
        ])->assertRedirect();

        $manager = User::create([
            'nama' => 'Manajer Perubahan Harga',
            'username' => 'manajer-harga',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $this->actingAs($manager)->put(route('manajer.menu.update', $menu->id_menu), [
            'nama_menu' => $menu->nama_menu,
            'kategori' => $menu->kategori,
            'harga_jual' => 15000,
            'is_aktif' => true,
        ])->assertRedirect();

        $this->actingAs($cashier)->get(route('kasir.pesanan.show', 1))
            ->assertOk()
            ->assertSee('Rp 10.000')
            ->assertSee('Rp 20.000')
            ->assertDontSee('Rp 15.000');

        $this->post(route('kasir.pesanan.store'), [
            'no_meja' => 4,
            'metode_bayar' => 'QRIS',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
        ])->assertRedirect(route('kasir.pesanan.show', 2));
        $this->assertDatabaseHas('detail_pesanans', [
            'id_pesanan' => 2,
            'harga_satuan' => 15000,
            'subtotal_item' => 15000,
        ]);

        $today = now()->toDateString();
        $this->actingAs($manager)
            ->get(route('manajer.laporan.penjualan', ['dari' => $today, 'sampai' => $today]))
            ->assertOk()
            ->assertSee('Rp 35.000');
        $this->get(route('manajer.laporan.margin'))
            ->assertOk()
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 1.000')
            ->assertSee('Rp 14.000');
    }

    // Status pesanan hanya maju dari Baru ke Diproses lalu Selesai.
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

    // Pembatalan pesanan Baru mengembalikan bahan tetapi mempertahankan riwayat.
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

    // Edit pesanan aktif mengganti rincian dan menyesuaikan saldo stok baru.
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
            'pajak' => 3000,
            'total' => 34500,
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

    // Jika validasi edit gagal, stok dan rincian lama dipulihkan oleh transaksi database.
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

    // Pesanan Diproses tidak dapat dibatalkan atau mengembalikan stok ulang.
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

    // Peran Manajer tidak mendapat akses ke halaman CRUD pesanan Kasir.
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

    // Akses langsung ke URL Manajer tetap ditolak untuk Kasir dan Pelanggan.
    public function test_manager_routes_are_forbidden_to_cashiers_and_customers_even_when_opened_directly(): void
    {
        $forbiddenManagerRoutes = [
            ['GET', 'manajer.bahan.index', []],
            ['POST', 'manajer.bahan.store', []],
            ['PUT', 'manajer.bahan.update', ['id' => 1]],
            ['GET', 'manajer.harga-bahan', []],
            ['POST', 'manajer.harga-bahan.sinkron', []],
            ['GET', 'manajer.menu.index', []],
            ['POST', 'manajer.menu.store', []],
            ['PUT', 'manajer.menu.update', ['id' => 1]],
            ['PATCH', 'manajer.menu.toggle', ['id' => 1]],
            ['GET', 'manajer.resep.index', []],
            ['POST', 'manajer.resep.store', []],
            ['PUT', 'manajer.resep.update', ['id' => 1]],
            ['DELETE', 'manajer.resep.destroy', ['id' => 1]],
            ['GET', 'manajer.stok-masuk.index', []],
            ['POST', 'manajer.stok-masuk.store', []],
            ['GET', 'manajer.laporan.penjualan', []],
            ['GET', 'manajer.laporan.bahan-menipis', []],
            ['GET', 'manajer.laporan.margin', []],
        ];
        $nonManagers = [
            User::create([
                'nama' => 'Kasir Hak Akses',
                'username' => 'kasir-hak-akses',
                'password' => 'password123',
                'role' => 'Kasir',
            ]),
            User::create([
                'nama' => 'Pelanggan Hak Akses',
                'no_hp' => '081111111112',
                'password' => 'password123',
                'role' => 'Pelanggan',
            ]),
        ];

        foreach ($nonManagers as $user) {
            $this->actingAs($user);
            foreach ($forbiddenManagerRoutes as [$method, $routeName, $parameters]) {
                $this->call($method, route($routeName, $parameters))
                    ->assertForbidden();
            }
        }

        $manager = User::create([
            'nama' => 'Manajer Hak Akses',
            'username' => 'manajer-hak-akses',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $cashierRoutes = [
            ['GET', 'kasir.pesanan.index', []],
            ['GET', 'kasir.pesanan.create', []],
            ['POST', 'kasir.pesanan.store', []],
            ['GET', 'kasir.pesanan.edit', ['id' => 1]],
            ['PUT', 'kasir.pesanan.update', ['id' => 1]],
            ['GET', 'kasir.pesanan.show', ['id' => 1]],
            ['PATCH', 'kasir.pesanan.ubah-status', ['id' => 1]],
            ['PATCH', 'kasir.pesanan.batalkan', ['id' => 1]],
            ['GET', 'kasir.menu.index', []],
        ];
        $this->actingAs($manager);
        foreach ($cashierRoutes as [$method, $routeName, $parameters]) {
            $this->call($method, route($routeName, $parameters))
                ->assertForbidden();
        }
    }

    // Nama menu pada katalog Manajer membuka halaman resep untuk menu tersebut.
    public function test_manager_can_open_a_menu_recipe_by_clicking_its_name(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Resep',
            'username' => 'manajer-resep',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
        $menu = Menu::create([
            'nama_menu' => 'Espresso',
            'kategori' => 'Minuman',
            'harga_jual' => 18000,
            'is_aktif' => true,
        ]);
        $bahan = Bahan::create([
            'nama_bahan' => 'Biji Kopi',
            'satuan_dasar' => 'g',
            'stok' => 100,
            'batas_minimum' => 50,
        ]);
        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 18,
        ]);

        $this->actingAs($manager)
            ->get(route('manajer.menu.index'))
            ->assertOk()
            ->assertSee(route('manajer.resep.index', ['id_menu' => $menu->id_menu]), false);

        $this->get(route('manajer.resep.index', ['id_menu' => $menu->id_menu]))
            ->assertOk()
            ->assertSeeText('Resep Espresso')
            ->assertSeeText('Biji Kopi')
            ->assertSeeText('100,00 g');
    }

    // Setelah menu baru dibuat, Manajer diarahkan untuk melengkapi resepnya.
    public function test_adding_a_menu_redirects_manager_to_its_recipe_page(): void
    {
        $manager = User::create([
            'nama' => 'Manajer Tambah Menu',
            'username' => 'manajer-tambah-menu',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);

        $response = $this->actingAs($manager)
            ->post(route('manajer.menu.store'), [
                'nama_menu' => 'Kopi Baru',
                'kategori' => 'Minuman',
                'harga_jual' => 22000,
                'is_aktif' => 1,
            ]);

        $menu = Menu::where('nama_menu', 'Kopi Baru')->firstOrFail();

        $response->assertRedirect(route('manajer.resep.index', ['id_menu' => $menu->id_menu]));
        $this->assertDatabaseHas('menus', [
            'id_menu' => $menu->id_menu,
            'nama_menu' => 'Kopi Baru',
        ]);

        $this->get(route('manajer.resep.index', ['id_menu' => $menu->id_menu]))
            ->assertOk()
            ->assertSeeText('Tambah bahan untuk Kopi Baru');
    }

    // Form Kasir menyembunyikan menu yang stoknya sudah di bawah batas minimum.
    public function test_cashier_order_form_hides_menu_when_ingredient_stock_is_below_minimum(): void
    {
        $cashier = User::create([
            'nama' => 'Kasir Stok Menipis',
            'username' => 'kasir-stok-menipis',
            'password' => 'password123',
            'role' => 'Kasir',
        ]);
        $availableMenu = Menu::create([
            'nama_menu' => 'Menu Tersedia',
            'kategori' => 'Minuman',
            'harga_jual' => 15000,
            'is_aktif' => true,
        ]);
        $lowStockMenu = Menu::create([
            'nama_menu' => 'Menu Stok Menipis',
            'kategori' => 'Minuman',
            'harga_jual' => 18000,
            'is_aktif' => true,
        ]);
        $availableIngredient = Bahan::create([
            'nama_bahan' => 'Bahan Tersedia',
            'satuan_dasar' => 'g',
            'stok' => 100,
            'batas_minimum' => 50,
            'harga_per_satuan' => 100,
        ]);
        $lowStockIngredient = Bahan::create([
            'nama_bahan' => 'Bahan Menipis',
            'satuan_dasar' => 'g',
            'stok' => 49,
            'batas_minimum' => 50,
            'harga_per_satuan' => 100,
        ]);
        Resep::create([
            'id_menu' => $availableMenu->id_menu,
            'id_bahan' => $availableIngredient->id_bahan,
            'takaran' => 10,
        ]);
        Resep::create([
            'id_menu' => $lowStockMenu->id_menu,
            'id_bahan' => $lowStockIngredient->id_bahan,
            'takaran' => 10,
        ]);

        $this->actingAs($cashier)
            ->get(route('kasir.pesanan.create'))
            ->assertOk()
            ->assertSeeText('Menu Tersedia')
            ->assertDontSeeText('Menu Stok Menipis');
    }

    private function createCashierMenuAndIngredient(float $stock = 100, float $takaran = 10): array
    {
        // Helper menyiapkan menu Kasir dengan satu resep dan jumlah stok yang dapat diatur.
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
