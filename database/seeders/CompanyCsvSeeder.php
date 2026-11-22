<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CompanyCsvSeeder extends Seeder
{
    // Menyamakan variasi nama bahan tertentu antara data resep dan katalog CSV.
    private const RECIPE_INGREDIENT_ALIASES = [
        'biji kopi arabica' => 'Biji kopi arabika',
    ];

    public function run(): void
    {
        // Seluruh seed katalog dijalankan atomik agar kegagalan tidak meninggalkan data parsial.
        DB::transaction(function (): void {
            $kategoriByNama = $this->seedKategori();
            $newBahanNames = [];
            $bahanByNama = $this->seedBahan($newBahanNames);
            $this->applyDemoStock($bahanByNama, $newBahanNames);
            $menuByKode = $this->seedMenu($kategoriByNama);
            $menuIds = array_map(
                static fn (Menu $menu): int => (int) $menu->id_menu,
                array_values($menuByKode)
            );
            $menuIdsWithOrders = DetailPesanan::whereIn('id_menu', $menuIds)
                ->distinct()
                ->pluck('id_menu')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $this->seedResep($menuByKode, $bahanByNama, $menuIdsWithOrders);
        });
    }

    private function seedKategori(): array
    {
        // Upsert kategori berdasarkan kode dan siapkan indeks berdasarkan nama yang dinormalisasi.
        $kategoriByNama = [];

        foreach ($this->readCsv('master_kategori_menu.csv') as $row) {
            $kategori = KategoriMenu::updateOrCreate(
                ['kode_kategori' => $row['kode_kategori']],
                ['nama_kategori' => $row['nama_kategori']]
            );

            $kategoriByNama[$this->normalizeName($kategori->nama_kategori)] = $kategori;
        }

        return $kategoriByNama;
    }

    private function seedBahan(array &$newBahanNames): array
    {
        // Impor bahan dengan satuan dasar; stok lama tidak ditimpa saat seed dijalankan kembali.
        $bahanByNama = [];

        foreach ($this->readCsv('bahan.csv') as $row) {
            [$stok, $satuan, $faktorKonversi] = $this->normalizeQuantity(
                $this->parseNumber($row['stok_awal'], 'stok_awal'),
                $row['satuan']
            );

            $hargaPerSatuan = $this->parseNumber($row['harga_per_satuan'], 'harga_per_satuan');
            if ($hargaPerSatuan < 0) {
                throw new RuntimeException("Harga bahan {$row['nama_bahan']} tidak boleh negatif.");
            }

            $bahan = Bahan::where('kode_bahan', $row['kode'])->first()
                ?? $this->findBahanByName($row['nama_bahan']);
            $isNew = $bahan === null;
            $bahan ??= new Bahan;

            $bahan->fill([
                'kode_bahan' => $row['kode'],
                'nama_bahan' => $row['nama_bahan'],
                'satuan_dasar' => $satuan,
                'batas_minimum' => $isNew ? 50 : $bahan->batas_minimum,
                'harga_per_satuan' => round($hargaPerSatuan / $faktorKonversi, 2),
                'harga_diperbarui_pada' => now(),
            ]);

            if ($isNew) {
                $bahan->stok = $stok;
                $newBahanNames[] = $this->normalizeName($bahan->nama_bahan);
            } elseif ($bahan->getOriginal('satuan_dasar') !== $satuan) {
                throw new RuntimeException(
                    "Satuan bahan {$bahan->nama_bahan} yang sudah tersimpan berbeda dari CSV. Stok tidak diubah."
                );
            }

            $bahan->save();

            $bahanByNama[$this->normalizeName($bahan->nama_bahan)] = $bahan;
        }

        return $bahanByNama;
    }

    private function applyDemoStock(array $bahanByNama, array $newBahanNames): void
    {
        // Data stok demo hanya diterapkan ke bahan yang baru dibuat pada proses ini.
        foreach ($this->readCsv('seed_stok_demo.csv') as $row) {
            $name = $this->canonicalIngredientName($row['nama_bahan']);
            $bahan = $bahanByNama[$this->normalizeName($name)] ?? null;

            if (! $bahan) {
                throw new RuntimeException("Bahan demo {$row['nama_bahan']} tidak ditemukan di bahan.csv.");
            }

            [$stok, $satuan] = $this->normalizeQuantity(
                $this->parseNumber($row['jumlah'], 'jumlah'),
                $row['satuan']
            );

            if ($satuan !== $bahan->satuan_dasar) {
                throw new RuntimeException("Satuan stok demo {$row['nama_bahan']} tidak sesuai dengan satuan bahan.");
            }

            if (in_array($this->normalizeName($bahan->nama_bahan), $newBahanNames, true)) {
                $bahan->update(['stok' => $stok]);
            }
        }
    }

    private function seedMenu(array $kategoriByNama): array
    {
        // Hubungkan setiap menu ke kategori, lalu perbarui katalog berdasarkan kode/nama.
        $menuByKode = [];

        foreach ($this->readCsv('menu.csv') as $row) {
            $kategori = $kategoriByNama[$this->normalizeName($row['kategori'])] ?? null;

            if (! $kategori) {
                throw new RuntimeException("Kategori {$row['kategori']} tidak ditemukan di master_kategori_menu.csv.");
            }

            $hargaJual = $this->parseNumber($row['harga_jual'], 'harga_jual');
            if ($hargaJual < 0) {
                throw new RuntimeException("Harga menu {$row['nama_menu']} tidak boleh negatif.");
            }

            $menu = Menu::where('kode_menu', $row['kode'])->first()
                ?? Menu::whereRaw('LOWER(TRIM(nama_menu)) = ?', [
                    $this->normalizeName($row['nama_menu']),
                ])->first()
                ?? new Menu;

            $menu->fill([
                'kode_menu' => $row['kode'],
                'nama_menu' => $row['nama_menu'],
                'kategori' => $kategori->nama_kategori,
                'kode_kategori' => $kategori->kode_kategori,
                'harga_jual' => $hargaJual,
                'is_aktif' => true,
            ]);
            $menu->save();

            $menuByKode[$row['kode']] = $menu;
        }

        return $menuByKode;
    }

    private function seedResep(array $menuByKode, array &$bahanByNama, array $menuIdsWithOrders): void
    {
        // Jangan menghapus atau mengganti resep menu yang sudah memiliki transaksi.
        $menuIds = array_map(
            static fn (Menu $menu): int => (int) $menu->id_menu,
            array_values($menuByKode)
        );
        $rows = $this->readCsv('resep.csv');
        $menuCodesWithMissingIngredients = [];

        foreach ($rows as $row) {
            $ingredientName = $this->canonicalIngredientName($row['nama_bahan']);
            if (! isset($bahanByNama[$this->normalizeName($ingredientName)])
                && ! $this->findBahanByName($ingredientName)) {
                $menuCodesWithMissingIngredients[$row['kode_menu']] = true;
            }
        }

        $menuIdsWithoutOrders = array_values(array_diff($menuIds, $menuIdsWithOrders));
        Resep::whereIn('id_menu', $menuIdsWithoutOrders)->delete();

        $menuIdsWithRecipes = Resep::whereIn('id_menu', $menuIds)
            ->distinct()
            ->pluck('id_menu')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $protectedMenuIds = array_flip(array_intersect($menuIdsWithOrders, $menuIdsWithRecipes));
        $warnedMenuIds = [];

        foreach ($rows as $row) {
            $menu = $menuByKode[$row['kode_menu']] ?? null;

            if (! $menu) {
                throw new RuntimeException("Menu dengan kode {$row['kode_menu']} tidak ditemukan.");
            }

            if (isset($menuCodesWithMissingIngredients[$row['kode_menu']])) {
                if (! isset($warnedMenuIds[$menu->id_menu])) {
                    $this->command?->warn(
                        "Resep {$menu->nama_menu} tidak diimpor karena mengandung bahan yang tidak terdaftar di bahan.csv."
                    );
                    $warnedMenuIds[$menu->id_menu] = true;
                }

                continue;
            }

            $ingredientName = $this->canonicalIngredientName($row['nama_bahan']);
            $bahan = $bahanByNama[$this->normalizeName($ingredientName)]
                ?? $this->findBahanByName($ingredientName);

            [$takaran, $satuan] = $this->normalizeQuantity(
                $this->parseNumber($row['takaran'], 'takaran'),
                $row['satuan']
            );

            if (! $bahan) {
                throw new RuntimeException("Bahan resep {$ingredientName} tidak ditemukan.");
            }
            if ($bahan->satuan_dasar !== $satuan) {
                throw new RuntimeException(
                    "Satuan resep {$row['nama_bahan']} ({$satuan}) tidak sesuai dengan satuan bahan ({$bahan->satuan_dasar})."
                );
            }

            $bahanByNama[$this->normalizeName($ingredientName)] = $bahan;

            if (isset($protectedMenuIds[$menu->id_menu])) {
                if (! isset($warnedMenuIds[$menu->id_menu])) {
                    $this->command?->warn(
                        "Resep {$menu->nama_menu} dipertahankan karena sudah memiliki transaksi."
                    );
                    $warnedMenuIds[$menu->id_menu] = true;
                }

                continue;
            }

            Resep::create([
                'id_menu' => $menu->id_menu,
                'id_bahan' => $bahan->id_bahan,
                'takaran' => $takaran,
            ]);
        }
    }

    private function readCsv(string $filename): array
    {
        // Baca CSV lokal, validasi header/jumlah kolom, dan selalu tutup file setelah dipakai.
        $path = database_path('seeders/data/'.$filename);
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("CSV {$filename} tidak dapat dibuka.");
        }

        try {
            $headers = fgetcsv($handle);
            if ($headers === false) {
                throw new RuntimeException("CSV {$filename} kosong.");
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            $headers = array_map(static fn (string $header): string => trim($header), $headers);
            $rows = [];

            while (($values = fgetcsv($handle)) !== false) {
                if ($values === [null]) {
                    continue;
                }

                if (count($values) !== count($headers)) {
                    throw new RuntimeException("Jumlah kolom pada CSV {$filename} tidak konsisten.");
                }

                $row = array_combine($headers, $values);
                foreach ($row as $key => $value) {
                    $row[$key] = trim((string) $value);
                }
                $rows[] = $row;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function normalizeQuantity(float $amount, string $unit): array
    {
        // Ubah satuan berat/volume ke g/ml; pcs tetap sebagai satuan hitungan.
        if ($amount < 0) {
            throw new RuntimeException('Takaran dan stok tidak boleh negatif.');
        }

        return match (strtolower(trim($unit))) {
            'kg' => [$amount * 1000, 'g', 1000],
            'g' => [$amount, 'g', 1],
            'liter', 'litre', 'l' => [$amount * 1000, 'ml', 1000],
            'ml' => [$amount, 'ml', 1],
            'pcs' => [$amount, 'pcs', 1],
            default => throw new RuntimeException("Satuan {$unit} tidak didukung."),
        };
    }

    private function parseNumber(string $value, string $field): float
    {
        // Pastikan kolom numerik pada CSV bisa dihitung sebelum dikonversi menjadi float.
        if (! is_numeric($value)) {
            throw new RuntimeException("Nilai {$field} '{$value}' bukan angka yang valid.");
        }

        return (float) $value;
    }

    private function canonicalIngredientName(string $name): string
    {
        // Terapkan alias untuk menghubungkan nama bahan resep dengan ejaan katalog.
        $trimmed = trim($name);

        return self::RECIPE_INGREDIENT_ALIASES[$this->normalizeName($trimmed)] ?? $trimmed;
    }

    private function findBahanByName(string $name): ?Bahan
    {
        // Pencarian tidak membedakan kapitalisasi atau spasi di awal/akhir nama.
        return Bahan::whereRaw('LOWER(TRIM(nama_bahan)) = ?', [
            $this->normalizeName($name),
        ])->first();
    }

    private function normalizeName(string $name): string
    {
        // Bentuk nama kanonis dipakai saat membandingkan data dari berbagai file CSV.
        return strtolower(trim($name));
    }
}
