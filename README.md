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

## Data Katalog UKK

CSV perusahaan disimpan di `database/seeders/data/` dan dimuat oleh `CompanyCsvSeeder` melalui `DatabaseSeeder`:

```sh
php artisan migrate --seed
```

Seeder menyimpan kode bahan/menu dan master kategori, menormalkan `kg` menjadi `g` serta `liter` menjadi `ml`, dan mengatur `batas_minimum` ke `0`. Harga bahan juga dikonversi ke satuan dasar. Stok demo Susu UHT menjadi `300 ml`; typo `Biji kopi arabica` pada resep dipetakan ke `Biji kopi arabika`.

`Susu oat` dan `Sirup vanila` tidak ada di CSV bahan, sehingga dibuat sebagai placeholder dengan stok dan harga `0`. Lengkapi harga serta stoknya sebelum menjual menu yang memakainya. Seeder mempertahankan stok bahan yang sudah ada dan tidak mengganti resep menu yang sudah memiliki detail transaksi.

Untuk menerapkan katalog pada database yang sudah berjalan, gunakan `php artisan db:seed`. Untuk membuat ulang database demo dari nol, gunakan `php artisan migrate:fresh --seed` **hanya pada database yang boleh dihapus**; perintah tersebut menghapus semua data yang ada.

## Pengelolaan Pesanan Kasir

Kasir dapat menambah dan melihat pesanan, mengedit pesanan berstatus `Baru` atau `Diproses`, melanjutkan status secara berurutan, serta menghapus dari daftar aktif dengan membatalkan pesanan. Pembatalan selalu meminta konfirmasi, mengembalikan stok, dan mempertahankan riwayat/struk dengan status `Dibatalkan`. Manajer tidak mendapat akses untuk mengubah pesanan.

Setiap detail pesanan menyimpan snapshot bahan yang dipakai agar edit dan pembatalan mengembalikan/mengurangi stok berdasarkan resep saat transaksi, meskipun resep diubah kemudian. Terapkan migration terbaru dengan `php artisan migrate`. Pesanan lama yang dibuat sebelum migration snapshot tidak dapat diedit karena pemakaian bahannya tidak tersimpan.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
