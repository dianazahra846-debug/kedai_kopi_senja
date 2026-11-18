<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## Migrasi, Impor Data, dan ERD

Migrasi skema berada di `database/migrations/`. Seeder awal `DatabaseSeeder` berada di `database/seeders/DatabaseSeeder.php`; seeder katalog CSV berada di `database/seeders/CompanyCsvSeeder.php`. Berkas CSV sumber berada di `database/seeders/data/`.

```sh
php artisan migrate --seed
```

CSV mempertahankan satuan aslinya. Saat diimpor, `kg` dikonversi menjadi `g` dan `liter` menjadi `ml` sesuai satuan dasar bahan. Karena itu, `seed_stok_demo.csv` mencatat Susu UHT sebanyak `0.3 liter`, yang disimpan sebagai `300 ml`. Batas minimum awal setiap bahan adalah `0`; harga bahan juga dikonversi ke satuan dasar.

Pencocokan nama bahan resep dilakukan setelah trim dan tanpa membedakan huruf besar/kecil. Alias typo eksplisit saat ini adalah `Biji kopi arabica` → `Biji kopi arabika`. Bahan resep yang tidak ditemukan di `bahan.csv` tidak dibuat sebagai placeholder; seluruh resep menu yang memerlukan bahan tak terdaftar tidak diimpor sehingga menu tersebut tidak dapat dipesan sampai resepnya dilengkapi. Seeder mempertahankan stok yang sudah ada dan resep menu yang sudah mempunyai transaksi.

Untuk menerapkan katalog pada database yang sudah berjalan, gunakan `php artisan db:seed`. Untuk membuat ulang database demo dari nol, gunakan `php artisan migrate:fresh --seed` **hanya pada database yang boleh dihapus**; perintah tersebut menghapus semua data yang ada.

ERD dalam format gambar SVG berada di `docs/erd/erd.svg`. Riwayat stok masuk juga menyimpan catatan pembelian, harga beli per satuan, dan total pengeluaran.

Jika Supplier tidak dikonfigurasi, tidak dapat dihubungi, atau mengembalikan respons gagal, harga lokal terakhir tetap dipakai. Halaman harga bahan menampilkan waktu pembaruan terakhir tersebut.
Konfigurasi opsional menggunakan `SUPPLIER_API_URL` dan `SUPPLIER_API_KEY` pada `.env`.

## APK Pelanggan

APK berada terpisah di `apk/KedaiKopiSenja.apk`; project Android WebView berada di `mobile/`. APK membuka halaman login pelanggan Laravel melalui `base_url` di `mobile/app/src/main/res/values/strings.xml`. Ganti nilai tersebut ke URL dasar deployment yang dapat diakses pelanggan sebelum build ulang:

```powershell
cd mobile
.\gradlew.bat assembleDebug
```

Hasil build tersedia di `mobile/app/build/outputs/apk/debug/app-debug.apk`. APK yang disertakan merupakan build debug.

### Akun dan pesanan pelanggan

- Pelanggan dapat mendaftar sendiri dengan nama, nomor HP, dan password. Nomor HP harus terdiri dari **10–15 digit angka ASCII**, tanpa huruf, spasi, tanda `+`, atau tanda baca; angka nol di depan diperbolehkan. Nomor HP harus unik di seluruh akun. Password dan konfirmasinya minimal 8 karakter.
- Pelanggan masuk menggunakan nomor HP dan password, dapat mengganti password dari menu Akun, dan dapat keluar melalui tombol Keluar setelah mengonfirmasi peringatan.
- Jika lupa password, pelanggan meminta kasir melakukan reset. Kasir memberikan password sementara; login berikutnya hanya mengizinkan pelanggan mengganti password sebelum membuka fitur lain.
- Pelanggan dapat memesan untuk meja 1–10 dengan pembayaran Tunai atau QRIS. Metode pembayaran hanya dicatat, bukan diproses. Validasi menu, resep, harga, dan stok memakai service transaksi yang sama dengan pesanan kasir.
- Satu pelanggan hanya boleh memiliki satu pesanan berstatus Baru dalam satu waktu. Pesanan pelanggan tidak bisa dibatalkan dari APK; tunggu kasir memprosesnya. Setelah status berubah dari Baru, pelanggan dapat membuat pesanan baru.
- Daftar pesanan dan struk dibatasi ke akun pelanggan yang sedang masuk. Pelanggan tidak dapat membuka pesanan akun lain.

## Pengelolaan Pesanan Kasir

Kasir dapat menambah dan melihat pesanan, mengedit pesanan berstatus `Baru` atau `Diproses`, melanjutkan status secara berurutan, serta membatalkan pesanan hanya saat status `Baru`. Pembatalan mengembalikan stok dan mempertahankan riwayat/struk dengan status `Dibatalkan`. Manajer tidak mendapat akses untuk mengubah pesanan.

Setiap detail pesanan menyimpan snapshot bahan yang dipakai agar edit dan pembatalan mengembalikan/mengurangi stok berdasarkan resep saat transaksi, meskipun resep diubah kemudian. Terapkan migration terbaru dengan `php artisan migrate`. Pesanan lama yang dibuat sebelum migration snapshot tidak dapat diedit karena pemakaian bahannya tidak tersimpan.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
