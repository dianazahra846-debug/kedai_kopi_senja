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

class CompanyCsvSeederTest extends TestCase
{
    use RefreshDatabase;

    // Memastikan seed katalog CSV idempoten, lengkap, dan dapat langsung dipakai membuat pesanan.
    public function test_company_csv_catalog_imports_every_menu_recipe_using_available_ingredients(): void
    {
        $this->seed();
        $this->assertDatabaseHas('users', [
            'username' => 'kasir',
            'nama' => 'Kasir',
        ]);
        $this->assertDatabaseMissing('users', ['nama' => 'Sari (Kasir)']);
        $susuAwal = Bahan::where('kode_bahan', 'BHN-003')->firstOrFail();
        $this->assertSame(300.0, (float) $susuAwal->stok);
        $this->assertSame('ml', $susuAwal->satuan_dasar);

        Bahan::where('kode_bahan', 'BHN-001')->update(['stok' => 4321]);
        Bahan::where('kode_bahan', 'BHN-003')->update(['stok' => 250]);
        $this->seed();

        $this->assertDatabaseCount('kategori_menus', 2);
        $this->assertDatabaseCount('bahans', 20);
        $this->assertDatabaseCount('menus', 14);
        $this->assertDatabaseCount('reseps', 63);

        $arabika = Bahan::where('kode_bahan', 'BHN-001')->firstOrFail();
        $this->assertSame('g', $arabika->satuan_dasar);
        $this->assertSame(4321.0, (float) $arabika->stok);
        $this->assertSame(180.0, (float) $arabika->harga_per_satuan);
        $this->assertSame(50.0, (float) $arabika->batas_minimum);

        $susuUht = Bahan::where('kode_bahan', 'BHN-003')->firstOrFail();
        $this->assertSame('ml', $susuUht->satuan_dasar);
        $this->assertSame(250.0, (float) $susuUht->stok);
        $this->assertSame(18.0, (float) $susuUht->harga_per_satuan);

        $flatWhite = Menu::where('kode_menu', 'MNU-005')->firstOrFail();
        $this->assertSame('DRINK', $flatWhite->kode_kategori);
        $this->assertDatabaseHas('reseps', [
            'id_menu' => $flatWhite->id_menu,
            'id_bahan' => $arabika->id_bahan,
        ]);

        $this->assertDatabaseMissing('bahans', ['nama_bahan' => 'Susu oat']);
        $this->assertDatabaseMissing('bahans', ['nama_bahan' => 'Sirup vanila']);
        $this->assertSame(0, Menu::whereDoesntHave('reseps')->count());

        $response = $this->actingAs(User::where('role', 'Kasir')->firstOrFail())
            ->post(route('kasir.pesanan.store'), [
                'no_meja' => 1,
                'metode_bayar' => 'Tunai',
                'items' => [[
                    'id_menu' => Menu::where('kode_menu', 'MNU-003')->value('id_menu'),
                    'jumlah' => 1,
                ]],
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('detail_pesanans', [
            'id_menu' => Menu::where('kode_menu', 'MNU-003')->value('id_menu'),
            'jumlah' => 1,
        ]);
    }

    // Memastikan seed tidak menimpa resep yang sudah dipakai transaksi lama.
    public function test_seeding_with_existing_orders_preserves_their_menu_recipes(): void
    {
        $kasir = User::create([
            'nama' => 'Kasir Existing',
            'username' => 'kasir-existing',
            'password' => 'password123',
            'role' => 'Kasir',
        ]);
        $bahanLama = Bahan::create([
            'nama_bahan' => 'Biji espresso lama',
            'satuan_dasar' => 'g',
            'stok' => 75,
            'batas_minimum' => 0,
            'harga_per_satuan' => 100,
        ]);
        $espresso = Menu::create([
            'nama_menu' => 'Espresso',
            'kategori' => 'Kopi',
            'harga_jual' => 15000,
            'is_aktif' => true,
        ]);
        $resepLama = Resep::create([
            'id_menu' => $espresso->id_menu,
            'id_bahan' => $bahanLama->id_bahan,
            'takaran' => 20,
        ]);
        $pesanan = Pesanan::create([
            'id_user' => $kasir->id_user,
            'no_meja' => 1,
            'metode_bayar' => 'Tunai',
            'status' => 'Selesai',
            'subtotal' => 15000,
            'service' => 750,
            'pajak' => 1575,
            'total' => 17325,
        ]);
        DetailPesanan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_menu' => $espresso->id_menu,
            'jumlah' => 1,
            'harga_satuan' => 15000,
            'subtotal_item' => 15000,
        ]);

        $this->seed();
        $this->seed();

        $this->assertDatabaseHas('reseps', [
            'id_resep' => $resepLama->id_resep,
            'id_menu' => $espresso->id_menu,
            'id_bahan' => $bahanLama->id_bahan,
            'takaran' => 20,
        ]);
        $this->assertSame(
            1,
            Resep::where('id_menu', $espresso->id_menu)->count()
        );
        $this->assertSame(75.0, (float) $bahanLama->fresh()->stok);
        $this->assertDatabaseHas('bahans', [
            'kode_bahan' => 'BHN-001',
            'nama_bahan' => 'Biji kopi arabika',
        ]);
    }
}
