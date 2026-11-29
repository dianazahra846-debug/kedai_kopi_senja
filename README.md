# Kedai Kopi Senja

## Ringkasan Sistem

**Kedai Kopi Senja** adalah aplikasi untuk mengelola pesanan, bahan, resep, stok, harga, laporan, dan akun pelanggan di kedai kopi. Penggunanya adalah **manajer**, **kasir**, dan **pelanggan**. Masalah utama klien adalah pencatatan pesanan yang mudah salah menghitung, stok bahan yang tidak selalu diperbarui dengan tepat, serta belum adanya pemisahan pekerjaan yang jelas antara staf dan pelanggan. Sistem ini membangun alur dari pemilihan menu oleh kasir atau pelanggan, validasi resep dan stok, penyimpanan total pesanan, perubahan status pesanan, pengurangan atau pengembalian stok, sampai tampilan laporan untuk manajer. Pelanggan menggunakan APK, sedangkan kasir dan manajer menggunakan tampilan web.

## Teknologi

| Bagian | Teknologi | Alasan pemilihan |
|---|---|---|
| Server, bahasa, dan logika | PHP 8.3+, Laravel 13 | PHP mudah dijalankan di XAMPP Windows dan Laravel menyediakan routing, autentikasi, ORM, validasi, migrasi, dan transaksi database. |
| Tampilan web | Blade, Tailwind CSS 4, Vite | Blade terintegrasi dengan Laravel; Tailwind mempercepat pembuatan antarmuka yang konsisten; Vite menangani aset JavaScript/CSS. |
| Database | MySQL/MariaDB; konfigurasi SQLite juga tersedia | MySQL cocok untuk XAMPP/XAMPP Windows; SQLite berguna untuk pengujian dan instalasi ringan. |
| APK pelanggan | Java Native Android dan `WebView` | APK Android dapat membungkus halaman login/pesanan pelanggan Laravel tanpa membuat API terpisah. |
| Build Android | Android Gradle Plugin 9.3.3, Gradle, Android SDK 37 | Sesuai proyek Android yang telah disiapkan dan mendukung perangkat Android API 24 ke atas. |
| Testing | PHPUnit 12 dan Laravel Feature Testing | Digunakan untuk menguji alur web, validasi, stok, pesanan, dan hak akses. |
| Layanan data supplier | HTTP/JSON melalui Laravel HTTP Client | Manajer dapat memperbarui harga bahan dari API supplier dengan API key dan tetap memakai harga terakhir saat layanan gagal. |

Versi Laravel dan paket utama tercatat pada `composer.json`; versi aset JavaScript tercatat pada `package.json`.

## Menjalankan Server

Petunjuk utama dibuat untuk **Windows dengan XAMPP**. Bagian XAMPP dapat disesuaikan untuk Linux yang memiliki PHP, Composer, MySQL/MariaDB, dan Node.js.

### Persiapan Windows/XAMPP

1. Pasang atau sediakan:
   - PHP 8.3 atau lebih baru dan MySQL/MariaDB.
   - Composer.
   - Node.js dan npm.
   - Git.
2. Nyalakan Apache dan MySQL pada XAMPP, lalu buka terminal di folder repositori.
3. Pasang dependency server:

   ```powershell
   composer install
   npm install
   npm run build
   ```

4. Buat file konfigurasi:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

5. Buat database MySQL, misalnya melalui phpMyAdmin atau terminal MySQL:

   ```sql
   CREATE DATABASE kedai_kopi_senja CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

6. Isi `.env`:

   ```dotenv
   APP_NAME="Kedai Kopi Senja"
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kedai_kopi_senja
   DB_USERNAME=root
   DB_PASSWORD=

   SUPPLIER_API_URL=https://alamat-server-supplier/kafe
   SUPPLIER_API_KEY=isi_api_key_supplier
   ```

   Jika belum punya layanan supplier, kosongkan keduanya. Sinkronisasi harga akan memberi peringatan dan memakai harga lokal terakhir. Jangan menaruh API key produksi atau rahasia nyata pada repositori.

7. Jalankan migrasi dan data awal:

   ```powershell
   php artisan migrate
   php artisan db:seed
   ```

   Untuk instalasi demo dari database yang benar-benar kosong, satu perintah yang lengkap adalah:

   ```powershell
   php artisan migrate:fresh --seed
   ```

   **PERINGATAN:** `migrate:fresh` menghapus seluruh tabel pada database yang dikonfigurasi. Jangan jalankan pada database produksi atau database yang berisi data yang tidak boleh hilang.

8. Jalankan server:

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

   Buka `http://127.0.0.1:8000`. Dari perangkat lain di jaringan yang sama, catat alamat IP komputer, misalnya `http://192.168.1.10:8000`, dan pastikan Windows Firewall mengizinkan port 8000.

### Persiapan Linux

1. Pasang PHP 8.3+, extension MySQL/SQLite yang diperlukan, Composer, Node.js/npm, dan server MySQL/MariaDB.
2. Clone repositori dan masuk ke folder:

   ```bash
   git clone <url-repositori>
   cd kedai_kopi_senja
   composer install
   npm install
   npm run build
   cp .env.example .env
   php artisan key:generate
   ```

3. Buat database dan isi `DB_*`, `APP_URL`, `SUPPLIER_API_URL`, serta `SUPPLIER_API_KEY` pada `.env`, seperti pada petunjuk Windows.
4. Jalankan:

   ```bash
   php artisan migrate
   php artisan db:seed
   php artisan serve --host=0.0.0.0 --port=8000
   ```

Untuk pengujian Laravel yang terisolasi, PHPUnit memakai SQLite in-memory. Jangan bergantung pada konfigurasi itu sebagai database runtime aplikasi.

## Memasang dan Mengatur APK

APK siap pasang tersedia di:

- `apk/KedaiKopiSenja.apk`
- Project sumber Android ada di `mobile/`.

### Memasang APK yang sudah tersedia

1. Aktifkan **Install unknown apps** untuk File Manager atau pengelola berkas pada Android.
2. Salin `apk/KedaiKopiSenja.apk` ke telepon.
3. Buka berkas APK dan pilih **Install**.
4. Buka aplikasi **Kedai Kopi Senja**.

### Mengubah alamat server

Alamat server bawaan berada di `mobile/app/src/main/res/values/strings.xml` pada nilai `base_url`.

```xml
<string name="base_url">https://server-kedai-contoh/kafe</string>
```

Aturan penting:

- APK membutuhkan alamat yang dapat dijangkau dari HP, bukan `localhost` atau `127.0.0.1` milik perangkat telepon.
- Untuk server lokal, HP dan komputer harus berada pada jaringan yang sama. Gunakan alamat IPv4 komputer, misalnya `http://192.168.1.10:8000`, jalankan Laravel pada host `0.0.0.0`, dan izinkan portnya di Windows Firewall. Build debug mengizinkan HTTP hanya ke host yang dikonfigurasi pada port 8000; build rilis tetap mewajibkan HTTPS.
- Untuk pengujian di jaringan atau produksi, sebaiknya deploy Laravel ke domain dengan sertifikat HTTPS, misalnya `https://kedai.example/kafe`.
- Karena aplikasi yang sudah terpasang menyimpan alamat `base_url` saat build, mengubah `.env` Laravel tidak mengubah alamat APK. Rebuild APK setelah mengubah nilai tersebut.
- Build dari folder `mobile/`:

  ```powershell
  cd mobile
  .\gradlew.bat assembleDebug
  ```

  hasilnya berada di `mobile/app/build/outputs/apk/debug/app-debug.apk`.

## Akun Uji

| Peran | Login | Password | Catatan |
|---|---|---|---|
| Manajer web | `manajer` | `password123` | Dibuat oleh seeder; mengelola bahan, menu, resep, stok, harga supplier, dan laporan. |
| Kasir web | `kasir` | `password123` | Dibuat oleh seeder; membuat dan mengelola pesanan serta reset password pelanggan. |
| Pelanggan web/APK | nomor HP `081234567890` | `password123` | Dibuat oleh seeder dan dapat login melalui APK memakai nomor HP. |

Semua password data demo adalah password uji. Ganti password untuk penggunaan nyata. Pelanggan juga dapat dibuat melalui halaman register di web/APK. Reset password kasir menghasilkan password sementara acak; login pelanggan wajib mengganti password sementara itu sebelum memakai fitur lain.

## Letak Berkas Penting

| Fungsi | Lokasi |
|---|---|
| Migrasi skema | `database/migrations/` |
| Migrasi ukuran/diskon pesanan | `database/migrations/2026_11_19_045820_add_size_and_discount_to_order_items.php` |
| Migrasi diskon pesanan | `database/migrations/2026_11_19_045821_add_discount_to_pesanans_table.php` |
| Migrasi penyesuaian stok | `database/migrations/2026_11_19_045823_create_penyesuaian_stoks_table.php` |
| Seeder akun dan pemanggil katalog | `database/seeders/DatabaseSeeder.php` |
| Impor katalog CSV | `database/seeders/CompanyCsvSeeder.php` |
| Data awal CSV | `database/seeders/data/*.csv` |
| Import katalog dari dashboard | `app/Services/CsvCatalogImporter.php`, halaman `resources/views/manajer/import-csv/index.blade.php` |
| Sumber Android/APK | `mobile/`; APK siap pasang `apk/KedaiKopiSenja.apk` |
| ERD | `docs/erd/erd.svg` |
| Pengujian fitur | `tests/Feature/` |

Perintah seeder data demo:

```powershell
php artisan db:seed
```

Untuk data demo lengkap pada database baru:

```powershell
php artisan migrate:fresh --seed
```

## Keputusan Implementasi

Hal-hal yang ditandai sebagai keputusan pengguna pada rancangan, beserta keputusan yang diterapkan:

- **Server database:** menggunakan MySQL/MariaDB untuk XAMPP dan menyediakan dukungan SQLite untuk pengujian.
- **Pembayaran:** status pembayaran dicatat sebagai `Tunai` atau `QRIS`, tetapi tidak terhubung ke gerbang pembayaran.
- **Happy Hour:** waktu dibuat berdasarkan waktu pesanan pada zona `14:00–16:00 Asia/Jakarta`; jam `16:00:00` tidak mendapatkan diskon.
- **Ukuran Large:** tambahan harga Rp5.000; takaran resep `g` dan `ml` dikali 1,5; takaran `pcs` tidak berubah.
- **Pajak dan service:** service 5% dihitung dari subtotal setelah diskon, kemudian pajak 10% dihitung dari subtotal setelah diskon.
- **Snapshot pesanan:** setiap detail menyimpan harga, ukuran, diskon, dan pemakaian bahan agar edit/pembatalan dapat dihitung tanpa bergantung sepenuhnya pada resep terbaru.
- **Edit pesanan:** pelanggan tidak memiliki fasilitas edit pesanan; kasir dapat mengedit pesanan berstatus `Baru` atau `Diproses`.
- **Batal pesanan:** hanya kasir dan hanya saat `Baru`; stok dikembalikan dan pesanan dipertahankan sebagai `Dibatalkan`.
- **Penyesuaian stok:** penambahan atau pengurangan wajib dicatat sebagai `Opname` atau `Rusak`, dengan alasan yang wajib diisi.
- **Hapus bahan:** hanya bahan dengan stok kosong dan tanpa resep, pembelian, atau riwayat penyesuaian stok yang dapat dihapus; catatan pesanan lama tetap menyimpan snapshot pemakaian bahannya.

### Penanganan CSV yang belum rapi

CSV diperlakukan sebagai data perusahaan, bukan dipaksa menjadi sempurna secara otomatis:

1. Satuan `kg` dikonversi ke `g` dan `liter` dikonversi ke `ml`.
2. Nama bahan dan menu dibersihkan dengan trim serta pencocokan tanpa membedakan huruf besar/kecil.
3. Nama resep `Biji kopi arabica` dipetakan ke bahan `Biji kopi arabika` melalui alias eksplisit seeder.
4. Bahan yang tidak ditemukan tidak dibuat diam-diam sebagai bahan baru.
5. Resep yang memerlukan bahan tak terdaftar tidak diimpor, sehingga menu terkait tidak dapat dipesan sampai data bahan/resep diperbaiki.
6. Seeder tidak menghapus stok yang sudah ada dan tidak menulis ulang resep untuk menu yang sudah memiliki pesanan.
7. Batas minimum data awal tidak tersedia di CSV; sistem memakai nilai minimum yang sudah ada atau nilai default yang ditentukan seeder.

Keputusan ini menghindari hilangnya stok asli atau membuat data bahan palsu. Kekeliruan CSV penting sebaiknya diperbaiki di sumber CSV, kemudian jalankan ulang seeder.

### Import CSV dari dashboard manajer

Manajer dapat membuka **Import CSV Menu & Bahan** dari sidebar dashboard. Pilih jenis katalog dan unggah file `.csv` maksimal 5 MB. File harus memiliki header berikut (urutan kolom boleh berbeda):

```csv
kode,nama_menu,kategori,harga_jual
```

```csv
kode,nama_bahan,stok_awal,satuan,harga_per_satuan
```

Impor memeriksa seluruh baris terlebih dahulu dan membatalkan semua perubahan jika ada baris yang tidak valid. Kode atau nama yang sudah terdaftar akan dipakai untuk memperbarui data yang cocok. Untuk bahan yang sudah ada, stok berjalan tidak ditimpa; nilai `stok_awal` hanya digunakan saat membuat bahan baru. Satuan `kg`/`liter` dikonversi ke `g`/`ml`. Impor menu tidak mengimpor resep; resep perlu dikelola terpisah dari halaman Kelola Resep.

## Lembar Self-check

Tabel berikut mengisi 14 butir penerimaan yang umum untuk skripsi/proyek Lampiran A. Jika Lampiran A versi tugas memuat istilah atau nomor butir lain, pemetaan tambahan harus dicocokkan oleh dosen/penguji.

| No. | Klaim penerimaan | Status | Langkah uji singkat |
|---|---|---|---|
| 1 | Login dan pemisahan hak Manajer, Kasir, dan Pelanggan | Sudah | Login masing-masing akun uji; buka URL fitur manajer dan kasir dengan peran berbeda; akses yang tidak sesuai harus ditolak. |
| 2 | Manajer dapat mengelola bahan, satuan, stok, dan batas minimum | Sudah | Tambah atau ubah bahan melalui menu Kelola Bahan; coba ubah satuan bahan yang sudah dipakai dan pastikan validasi ditampilkan. |
| 3 | Manajer dapat mengelola menu beserta harga dan status aktif | Sudah | Tambah/ubah menu, ubah harga, lalu nonaktifkan menu dan pastikan menu tidak dapat dipesan. |
| 4 | Manajer dapat mengelola resep bahan untuk setiap menu | Sudah | Tambah resep, ubah takaran, lihat stok pembatas, lalu buat pesanan dan cocokkan pemakaian bahan dengan resep. |
| 5 | Kasir dapat membuat, melihat, mengubah, memproses, menyelesaikan, dan membatalkan pesanan | Sudah | Buat pesanan baru, edit saat `Baru`, ubah status sampai `Selesai`, serta buat pesanan lain dan batalkan saat `Baru`. |
| 6 | Pelanggan dapat register/login/reset/ganti password melalui web atau APK | Sudah | Register nomor unik, login APK, lupa password melalui kasir, login dengan password sementara, lalu ganti password. |
| 7 | APK terbatas pada data pesanan pelanggan yang sedang login | Sudah | Login pelanggan A, buka daftar pesanan, coba buka URL pesanan milik pelanggan B; hasil harus `404` atau tidak ditemukan. |
| 8 | Ukuran Regular/Large tersedia untuk kategori Minuman | Sudah | Pesan menu Minuman dengan Large; lihat tambahan Rp5.000, takaran `g/ml` menjadi 1,5×, dan `pcs` tetap 1×. |
| 9 | Diskon Happy Hour 14.00–15.59 WIB untuk Minuman | Sudah | Buat pesanan pada 14:00 dan 15:59; pastikan diskon 20% hanya Minuman. Uji pada 16:00 dan pastikan tidak ada diskon. |
| 10 | Service dan pajak dihitung berdasarkan subtotal setelah diskon | Sudah | Pesan Minuman di Happy Hour; hitung subtotal − diskon, service 5%, pajak 10% dari subtotal bersih, lalu cocokkan total struk. |
| 11 | Stok berkurang saat pesanan dibuat dan dikembalikan saat pesanan dibatalkan atau diedit | Sudah | Catat stok awal, buat pesanan, edit, batalkan, lalu bandingkan stok dengan snapshot pemakaian bahan. |
| 12 | Penyesuaian stok Rusak/Opname dapat dicatat beserta alasan | Sudah | Buka Stok Masuk & Pembelian, coba simpan tanpa alasan, lalu uji tambah/kurang opname dan pengurangan bahan rusak. |
| 13 | Sinkronisasi harga supplier memiliki API key dan fallback harga terakhir | Sudah | Konfigurasi URL/key, sinkronkan; kemudian matikan URL atau responskan error dan pastikan harga terakhir tetap dipakai. |
| 14 | Laporan dan riwayat menampilkan data yang benar | Sudah | Buka laporan penjualan, bahan menipis, margin, riwayat pembelian, dan riwayat penyesuaian pada data uji. |

### Fitur opsional yang dikerjakan

- Ukuran Regular/Large untuk Minuman beserta pengali takaran resep.
- Promo Happy Hour 20% untuk kategori Minuman.
- Penyesuaian stok bahan rusak dan opname beserta riwayat.
- Diskon dan ukuran tersimpan sebagai snapshot transaksi.
- Pembaruan laporan pendapatan agar memakai nilai setelah diskon.
- Build APK Android WebView dengan pembatasan domain/trusted page.
- HTTP supplier dengan fallback harga lokal dan X-API-KEY.
- Tes otomatis untuk ukuran, promo, perhitungan pajak, penyesuaian stok, dan pembatasan peran.

## Belum Selesai / Keterbatasan

- **Pelaporan fiskal:** pajak dan service adalah perhitungan aplikasi tanpa integrasi e-faktur, pembayaran fiskal, atau sinkronisasi akuntansi.
- **APK:** APK saat ini adalah WebView, bukan aplikasi Android native yang memanggil API; alamat HTTPS dan jaringan internet lokal sangat bergantung pada konfigurasi server/domain.
- **APK lokal di HP:** `localhost`, `127.0.0.1`, atau alamat loopback komputer tidak merujuk ke server Laravel dari telepon.
- **Lampiran A:** dokumen Lampiran A fisik tidak tersedia di repositori, sehingga tabel 14 butir di atas adalah pemetaan berdasarkan fitur dan peran proyek, bukan kutipan penomoran dokumen resmi.
- **Pelanggan lama:** pesanan lama tanpa snapshot bahan belum memiliki pemakaian bahan yang aman untuk diedit; sistem menolak edit pesanan lama tersebut.
- **CSV:** tidak semua data CSV dapat dibersihkan bila nama bahan tidak cocok; seeder melewati menu yang bergantung pada bahan tak terdaftar.
- **Seeder demo:** seeder menjaga data yang sudah ada pada sebagian area, jadi `migrate:fresh --seed` diperlukan bila ingin hasil demo yang benar-benar bersih dan hanya pada database uji.
- **Keamanan produksi:** sementara `.env.example` memakai konfigurasi aman sebagai template, kredensial contoh/deployment harus diganti dan kunci rahasia tidak boleh disalin ke repositori.
- **Tes otomatis:** suite pengujian memakai SQLite in-memory; pengujian MySQL end-to-end produksi masih perlu dijalankan.

## Alat dan Sumber yang Dipakai

| Alat/sumber | Bagian yang dipakai |
|---|---|
| Laravel 13, dokumentasi/pola framework | Migration, Eloquent, routing, transaksi database, validation, testing, dan rendering Blade. |
| PHP 8.5, XAMPP/MySQL pada lingkungan pengembangan | Menjalankan dan menguji aplikasi lokal serta database. |
| Composer | Dependency PHP dan perintah Artisan. |
| Node.js/npm/Vite/Tailwind | Build tampilan web dan aset frontend. |
| Android Studio/Gradle/Java | Build dan konfigurasi APK WebView. |
| PHPUnit dan Laravel Feature Testing | Tes login, peran, pesanan, stok, ukuran, promo, dan penyesuaian stok. |
| Git | Melihat struktur perubahan dan riwayat berkas. |
| Copilot SDK / AI Copilot | Membaca struktur aplikasi, menyusun implementasi, menambah tes, memperbaiki konsistensi kode, dan menyusun README ini. |
| Laravel Boost | Mengecek praktik Laravel, konteks instalasi, migrasi, dan pola pengujian yang sesuai framework. |

Hasil AI tidak dianggap selesai tanpa pemeriksaan manual. Perubahan yang dipilih dan disesuaikan meliputi:

- Menulis ulang README dari template Laravel menjadi dokumentasi proyek.
- Memusatkan perhitungan pesanan pada `PesananService` agar kasir dan pelanggan memakai logika yang sama.
- Menyimpan ukuran, harga satuan, diskon item, dan pemakaian bahan sebagai snapshot.
- Menggunakan zona waktu Asia/Jakarta hanya pada pemeriksaan batas Happy Hour, sedangkan timestamp database tetap mengikuti konfigurasi Laravel.
- Menambahkan `PenyesuaianStok` dengan alasan wajib, jenis, arah perubahan, dan pencatat.
- Memperbaiki pajak lama agar dihitung dari subtotal setelah diskon sesuai permintaan.
- Menambahkan dan memperbaiki tes lama yang mengharapkan aturan pajak lama.
- Menjalankan formatter Pint, build Vite, tes PHPUnit, dan pemeriksaan route sebelum dokumentasi selesai.

## Lisensi

Project ini memakai lisensi [MIT](https://opensource.org/licenses/MIT) sebagaimana template Laravel.
