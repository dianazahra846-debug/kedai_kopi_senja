<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CsvImportControllerTest extends TestCase
{
    use RefreshDatabase;

    // Impor kode yang sudah ada memperbarui katalog, sedangkan kode baru membuat data baru.
    public function test_manager_can_import_menu_rows_and_update_existing_catalog_items(): void
    {
        $manager = $this->createManager();
        KategoriMenu::create([
            'kode_kategori' => 'DRINK',
            'nama_kategori' => 'Minuman',
        ]);
        $existing = Menu::create([
            'kode_menu' => 'MNU-015',
            'nama_menu' => 'Es Kopi Lama',
            'kategori' => 'Minuman',
            'kode_kategori' => 'DRINK',
            'harga_jual' => 20000,
            'is_aktif' => false,
        ]);

        $response = $this->actingAs($manager)->post(route('manajer.import-csv.store'), [
            'jenis' => 'menu',
            'file' => UploadedFile::fake()->createWithContent(
                'menu.csv',
                "kode,nama_menu,kategori,harga_jual\nMNU-015,Es Kopi Baru,Minuman,25000\nMNU-016,Teh Baru,Minuman,12000\n"
            ),
        ]);

        $response->assertRedirect()
            ->assertSessionHas('success', 'Impor menu berhasil: 1 data baru dan 1 data diperbarui.');
        $this->assertSame(2, Menu::count());
        $this->assertDatabaseHas('menus', [
            'id_menu' => $existing->id_menu,
            'nama_menu' => 'Es Kopi Baru',
            'harga_jual' => '25000.00',
            'is_aktif' => 0,
        ]);
        $this->assertDatabaseHas('menus', [
            'kode_menu' => 'MNU-016',
            'nama_menu' => 'Teh Baru',
            'kode_kategori' => 'DRINK',
            'is_aktif' => 1,
        ]);
    }

    // Satuan dikonversi ke satuan dasar dan impor ulang mempertahankan stok berjalan.
    public function test_manager_can_import_and_update_ingredients_without_overwriting_existing_stock(): void
    {
        $manager = $this->createManager();
        $response = $this->actingAs($manager)->post(route('manajer.import-csv.store'), [
            'jenis' => 'bahan',
            'file' => UploadedFile::fake()->createWithContent(
                'bahan.csv',
                "kode,nama_bahan,stok_awal,satuan,harga_per_satuan\nBHN-021,Bubuk vanila,1,kg,120000\n"
            ),
        ]);

        $response->assertRedirect()
            ->assertSessionHas('success', 'Impor bahan berhasil: 1 data baru dan 0 data diperbarui.');
        $bahan = Bahan::where('kode_bahan', 'BHN-021')->firstOrFail();
        $this->assertSame('g', $bahan->satuan_dasar);
        $this->assertSame(1000.0, (float) $bahan->stok);
        $this->assertSame(120.0, (float) $bahan->harga_per_satuan);
        $this->assertSame(50.0, (float) $bahan->batas_minimum);

        $bahan->update(['stok' => 725]);
        $this->post(route('manajer.import-csv.store'), [
            'jenis' => 'bahan',
            'file' => UploadedFile::fake()->createWithContent(
                'bahan.csv',
                "kode,nama_bahan,stok_awal,satuan,harga_per_satuan\nBHN-021,Bubuk vanila kualitas baru,2,kg,150000\n"
            ),
        ])->assertRedirect()
            ->assertSessionHas('success', 'Impor bahan berhasil: 0 data baru dan 1 data diperbarui.');

        $this->assertSame(725.0, (float) $bahan->fresh()->stok);
        $this->assertSame('Bubuk vanila kualitas baru', $bahan->fresh()->nama_bahan);
        $this->assertSame(150.0, (float) $bahan->fresh()->harga_per_satuan);
    }

    // Kesalahan pada satu baris harus membatalkan seluruh transaksi impor.
    public function test_invalid_csv_rolls_back_all_rows_and_shows_the_invalid_line(): void
    {
        $manager = $this->createManager();

        $this->actingAs($manager)
            ->from(route('manajer.import-csv.index'))
            ->post(route('manajer.import-csv.store'), [
                'jenis' => 'menu',
                'file' => UploadedFile::fake()->createWithContent(
                    'menu.csv',
                    "kode,nama_menu,kategori,harga_jual\nMNU-017,Menu Valid,Minuman,12000\nMNU-018,Menu Tidak Valid,Minuman,bukan-angka\n"
                ),
            ])
            ->assertRedirect(route('manajer.import-csv.index'))
            ->assertSessionHasErrors([
                'file' => 'Baris 3: Kolom harga_jual harus berupa angka antara 0 sampai 9999999999.99.',
            ]);

        $this->assertDatabaseCount('menus', 0);
    }

    // File unggahan harus berformat CSV dan memilih jenis katalog yang didukung.
    public function test_upload_requires_csv_file_and_supported_type(): void
    {
        $manager = $this->createManager();

        $this->actingAs($manager)
            ->from(route('manajer.import-csv.index'))
            ->post(route('manajer.import-csv.store'), [
                'jenis' => 'resep',
                'file' => UploadedFile::fake()->create('resep.pdf', 5, 'application/pdf'),
            ])
            ->assertRedirect(route('manajer.import-csv.index'))
            ->assertSessionHasErrors(['jenis', 'file']);

        $this->assertDatabaseCount('menus', 0);
        $this->assertDatabaseCount('bahans', 0);
    }

    // Rute impor hanya dapat dijalankan oleh akun Manajer.
    public function test_only_managers_can_access_csv_import(): void
    {
        $cashier = User::create([
            'nama' => 'Kasir Pengujian',
            'username' => 'kasir-csv-pengujian',
            'password' => 'password123',
            'role' => 'Kasir',
        ]);

        $this->actingAs($cashier)
            ->get(route('manajer.import-csv.index'))
            ->assertForbidden();

        $this->post(route('manajer.import-csv.store'), [
            'jenis' => 'menu',
        ])->assertForbidden();
    }

    // Middleware autentikasi mengarahkan pengunjung tanpa sesi ke halaman login.
    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $this->get(route('manajer.import-csv.index'))
            ->assertRedirect(route('login'));
    }

    // Halaman impor menampilkan contoh header agar format data sumber sesuai.
    public function test_manager_sees_csv_headers_and_upload_guidance(): void
    {
        $this->actingAs($this->createManager())
            ->get(route('manajer.import-csv.index'))
            ->assertOk()
            ->assertSee('kode,nama_menu,kategori,harga_jual')
            ->assertSee('kode,nama_bahan,stok_awal,satuan,harga_per_satuan')
            ->assertSee('Stok awal hanya dipakai untuk bahan baru');
    }

    private function createManager(): User
    {
        // Membuat akun Manajer khusus untuk rangkaian skenario impor.
        return User::create([
            'nama' => 'Manajer CSV',
            'username' => 'manajer-csv-pengujian',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
    }
}
