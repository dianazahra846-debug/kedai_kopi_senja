<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CsvCatalogImporter
{
    // Batas ini mencegah satu file impor memuat baris yang terlalu banyak sekaligus.
    private const MAX_ROWS = 5000;

    // Membaca dan memvalidasi CSV, lalu menerapkan perubahan katalog dalam satu transaksi.
    /**
     * @return array{created: int, updated: int}
     */
    public function import(string $path, string $jenis): array
    {
        $rows = $this->readRows($path, $jenis);

        return DB::transaction(function () use ($rows, $jenis): array {
            return match ($jenis) {
                'menu' => $this->importMenus($rows),
                'bahan' => $this->importBahans($rows),
                default => throw ValidationException::withMessages([
                    'jenis' => 'Jenis CSV tidak didukung.',
                ]),
            };
        }, 3);
    }

    /**
     * @return list<array<string, string>>
     */
    private function readRows(string $path, string $jenis): array
    {
        // Kolom wajib berbeda sesuai jenis katalog yang dipilih.
        $requiredHeaders = $jenis === 'menu'
            ? ['kode', 'nama_menu', 'kategori', 'harga_jual']
            : ['kode', 'nama_bahan', 'stok_awal', 'satuan', 'harga_per_satuan'];

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'File CSV tidak dapat dibaca.']);
        }

        try {
            $headers = fgetcsv($handle, null, ',', '"', '');
            if ($headers === false) {
                throw ValidationException::withMessages(['file' => 'File CSV kosong.']);
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $headers = array_map(static fn ($header): string => trim((string) $header), $headers);

            if (count($headers) !== count(array_unique($headers))) {
                throw ValidationException::withMessages(['file' => 'Header CSV tidak boleh duplikat.']);
            }

            // Cocokkan header sebelum membaca data supaya kesalahan format cepat diketahui.
            $missingHeaders = array_diff($requiredHeaders, $headers);
            if ($missingHeaders !== []) {
                throw ValidationException::withMessages([
                    'file' => 'Header CSV tidak sesuai. Kolom wajib: '.implode(', ', $requiredHeaders).'.',
                ]);
            }

            $rows = [];
            $lineNumber = 1;
            // Lewati baris kosong, tetapi tolak jumlah kolom yang tidak sama dengan header.
            while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $lineNumber++;

                if ($values === [null] || count(array_filter($values, static fn ($value): bool => trim((string) $value) !== '')) === 0) {
                    continue;
                }

                if (count($values) !== count($headers)) {
                    throw ValidationException::withMessages([
                        'file' => "Jumlah kolom pada baris {$lineNumber} tidak sesuai dengan header CSV.",
                    ]);
                }

                if (count($rows) >= self::MAX_ROWS) {
                    throw ValidationException::withMessages([
                        'file' => 'CSV maksimal berisi '.self::MAX_ROWS.' baris data.',
                    ]);
                }

                $row = array_combine($headers, array_map(
                    static fn ($value): string => trim((string) $value),
                    $values
                ));
                $row['_baris'] = (string) $lineNumber;
                $rows[] = $row;
            }

            if ($rows === []) {
                throw ValidationException::withMessages(['file' => 'CSV tidak memiliki baris data.']);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @return array{created: int, updated: int}
     */
    private function importMenus(array $rows): array
    {
        // Kode dan nama unik dalam file; data yang sudah ada diperbarui, sisanya dibuat baru.
        $codes = [];
        $names = [];
        $counts = ['created' => 0, 'updated' => 0];

        foreach ($rows as $row) {
            $line = $row['_baris'];
            $code = $row['kode'];
            $name = $row['nama_menu'];
            $categoryName = $row['kategori'];

            $this->requireText($code, 'kode', $line, 20);
            $this->requireText($name, 'nama_menu', $line, 255);
            $this->requireText($categoryName, 'kategori', $line, 50);
            $price = $this->parseNonNegativeNumber($row['harga_jual'], 'harga_jual', $line);
            $normalizedCode = mb_strtolower($code);
            $normalizedName = mb_strtolower($name);

            if (isset($codes[$normalizedCode]) || isset($names[$normalizedName])) {
                $this->invalidRow($line, 'Kode dan nama menu tidak boleh berulang dalam satu file.');
            }
            $codes[$normalizedCode] = true;
            $names[$normalizedName] = true;

            $category = KategoriMenu::whereRaw('LOWER(TRIM(nama_kategori)) = ?', [
                mb_strtolower($categoryName),
            ])->first();

            $menu = Menu::where('kode_menu', $code)->first()
                ?? Menu::whereRaw('LOWER(TRIM(nama_menu)) = ?', [$normalizedName])->first();

            if (! $menu) {
                $menu = new Menu;
                $menu->is_aktif = true;
                $counts['created']++;
            } else {
                $counts['updated']++;
            }

            $menu->fill([
                'kode_menu' => $code,
                'nama_menu' => $name,
                'kategori' => $category?->nama_kategori ?? $categoryName,
                'kode_kategori' => $category?->kode_kategori,
                'harga_jual' => $price,
            ]);
            $menu->save();
        }

        return $counts;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @return array{created: int, updated: int}
     */
    private function importBahans(array $rows): array
    {
        // Satuan diseragamkan ke g/ml/pcs agar konsisten dengan resep dan stok aplikasi.
        $codes = [];
        $names = [];
        $counts = ['created' => 0, 'updated' => 0];

        foreach ($rows as $row) {
            $line = $row['_baris'];
            $code = $row['kode'];
            $name = $row['nama_bahan'];
            $unit = mb_strtolower($row['satuan']);

            $this->requireText($code, 'kode', $line, 20);
            $this->requireText($name, 'nama_bahan', $line, 255);
            [$initialStock, $baseUnit, $conversionFactor] = $this->normalizeQuantity(
                $this->parseNonNegativeNumber($row['stok_awal'], 'stok_awal', $line),
                $unit,
                $line
            );
            $price = $this->parseNonNegativeNumber($row['harga_per_satuan'], 'harga_per_satuan', $line);
            $normalizedCode = mb_strtolower($code);
            $normalizedName = mb_strtolower($name);

            if (isset($codes[$normalizedCode]) || isset($names[$normalizedName])) {
                $this->invalidRow($line, 'Kode dan nama bahan tidak boleh berulang dalam satu file.');
            }
            $codes[$normalizedCode] = true;
            $names[$normalizedName] = true;

            $bahan = Bahan::where('kode_bahan', $code)->first()
                ?? Bahan::whereRaw('LOWER(TRIM(nama_bahan)) = ?', [$normalizedName])->first();
            $isNew = $bahan === null;

            if (! $isNew && $bahan->satuan_dasar !== $baseUnit) {
                $this->invalidRow(
                    $line,
                    "Satuan bahan {$bahan->nama_bahan} berubah dari {$bahan->satuan_dasar} menjadi {$baseUnit}; satuan bahan yang telah digunakan tidak dapat diubah."
                );
            }

            $nameConflict = Bahan::whereRaw('LOWER(TRIM(nama_bahan)) = ?', [$normalizedName])
                ->when($bahan, fn ($query) => $query->where('id_bahan', '!=', $bahan->id_bahan))
                ->exists();
            if ($nameConflict) {
                $this->invalidRow($line, "Nama bahan {$name} sudah digunakan oleh bahan lain.");
            }

            if ($isNew) {
                $bahan = new Bahan;
                $bahan->stok = $initialStock;
                $bahan->batas_minimum = 50;
                $counts['created']++;
            } else {
                $counts['updated']++;
            }

            $bahan->fill([
                'kode_bahan' => $code,
                'nama_bahan' => $name,
                'satuan_dasar' => $baseUnit,
                'harga_per_satuan' => round($price / $conversionFactor, 2),
                'harga_diperbarui_pada' => now(),
            ]);
            $bahan->save();
        }

        return $counts;
    }

    private function requireText(string $value, string $field, string $line, int $maxLength): void
    {
        // Menolak teks kosong atau terlalu panjang dengan menyertakan nomor baris CSV.
        if ($value === '' || mb_strlen($value) > $maxLength) {
            $this->invalidRow($line, "Kolom {$field} wajib diisi dan maksimal {$maxLength} karakter.");
        }
    }

    private function parseNonNegativeNumber(string $value, string $field, string $line): float
    {
        // Nilai numerik dibatasi agar tidak negatif dan masih muat pada kolom database.
        if (! is_numeric($value) || (float) $value < 0 || (float) $value > 9999999999.99) {
            $this->invalidRow($line, "Kolom {$field} harus berupa angka antara 0 sampai 9999999999.99.");
        }

        return (float) $value;
    }

    /**
     * @return array{float, string, int}
     */
    private function normalizeQuantity(float $amount, string $unit, string $line): array
    {
        // Ubah kg/liter ke satuan dasar gram/mililiter sambil menyimpan faktor konversinya.
        $quantity = match (trim($unit)) {
            'kg' => [$amount * 1000, 'g', 1000],
            'g' => [$amount, 'g', 1],
            'liter', 'litre', 'l' => [$amount * 1000, 'ml', 1000],
            'ml' => [$amount, 'ml', 1],
            'pcs' => [$amount, 'pcs', 1],
            default => $this->invalidUnit($unit, $line),
        };

        if ($quantity[0] > 9999999999.99) {
            $this->invalidRow($line, 'Jumlah setelah konversi satuan melebihi batas penyimpanan.');
        }

        return $quantity;
    }

    private function invalidUnit(string $unit, string $line): never
    {
        // Jalur ini dipakai saat satuan CSV tidak termasuk daftar satuan yang didukung.
        $this->invalidRow($line, "Satuan '{$unit}' tidak didukung. Gunakan kg, g, liter, ml, atau pcs.");
    }

    private function invalidRow(string $line, string $message): never
    {
        // Mengubah kesalahan data menjadi pesan validasi yang dapat ditampilkan pada form impor.
        throw ValidationException::withMessages([
            'file' => "Baris {$line}: {$message}",
        ]);
    }
}
