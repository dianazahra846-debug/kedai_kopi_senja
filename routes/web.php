
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Kasir\PesananKasirController;
use App\Http\Controllers\Kasir\ResetPasswordController;
use App\Http\Controllers\Manajer\BahanController;
use App\Http\Controllers\Manajer\CsvImportController;
use App\Http\Controllers\Manajer\LaporanController;
use App\Http\Controllers\Manajer\MenuController;
use App\Http\Controllers\Manajer\ResepController;
use App\Http\Controllers\Manajer\StokMasukController;
use App\Http\Controllers\Pelanggan\PesananPelangganController;
use Illuminate\Support\Facades\Route;

// Kalau buka alamat utama, langsung arahkan ke halaman masuk staf.
Route::get('/', fn () => redirect()->route('login'));

// Rute masuk/daftar hanya tersedia bagi pengguna yang belum memiliki sesi login.
Route::middleware('guest')->group(function () {

    // Masuk buat staf
    Route::get('/login', [AuthController::class, 'showLoginStaf'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'loginStaf'])
        ->name('login.post');

    // Masuk dan daftar pelanggan, khusus buat dipakai website sama APK
    Route::get('/pelanggan/login', [AuthController::class, 'showLoginPelanggan'])
        ->name('pelanggan.login');

    Route::post('/pelanggan/login', [AuthController::class, 'loginPelanggan'])
        ->name('pelanggan.login.post');

    Route::get('/pelanggan/register', [AuthController::class, 'showRegisterPelanggan'])
        ->name('pelanggan.register');

    Route::post('/pelanggan/register', [AuthController::class, 'registerPelanggan'])
        ->name('pelanggan.register.post');

    // Reset kata sandi hanya dapat diminta dengan email pelanggan yang sudah diverifikasi.
    Route::get('/pelanggan/lupa-password', [AuthController::class, 'showPasswordRequest'])
        ->name('password.request');

    Route::post('/pelanggan/lupa-password', [AuthController::class, 'sendPasswordResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/pelanggan/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])
        ->name('password.reset');

    Route::post('/pelanggan/reset-password', [AuthController::class, 'resetPassword'])
        ->name('password.update');
});

// Link verifikasi email boleh dibuka lewat browser lain, jadi sesi WebView nggak harus sama.
Route::get('/pelanggan/email/verifikasi/{id}/{hash}', [AuthController::class, 'verifyCustomerEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// Keluar menghapus sesi dan token CSRF akun aktif.
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Staf yang sudah login bisa buka form ganti password dan ngirim perubahannya.
Route::middleware(['auth', 'role:Kasir,Manajer'])->group(function () {
    Route::view('/akun/password', 'akun.ganti-password')
        ->name('akun.password');

    Route::post('/akun/password', [AuthController::class, 'updatePassword'])
        ->name('akun.password.update');
});

// Semua rute di bawah ini cuma buat Manajer dan pakai awalan/ nama manajer.
Route::middleware(['auth', 'role:Manajer'])
    ->prefix('manajer')
    ->name('manajer.')
    ->group(function () {

        // Import CSV katalog
        Route::get('/import-csv', [CsvImportController::class, 'index'])->name('import-csv.index');
        Route::post('/import-csv', [CsvImportController::class, 'store'])->name('import-csv.store');

        // Bahan sama supplier
        Route::get('/bahan', [BahanController::class, 'index'])->name('bahan.index');
        Route::post('/bahan', [BahanController::class, 'store'])->name('bahan.store');
        Route::put('/bahan/{id}', [BahanController::class, 'update'])->name('bahan.update');
        Route::delete('/bahan/{id}', [BahanController::class, 'destroy'])->name('bahan.destroy');

        Route::get('/harga-bahan', [BahanController::class, 'hargaSupplier'])->name('harga-bahan');
        Route::post('/harga-bahan/sinkron', [BahanController::class, 'sinkronHarga'])->name('harga-bahan.sinkron');

        // Daftar menu
        Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
        Route::post('/menu', [MenuController::class, 'store'])->name('menu.store');
        Route::put('/menu/{id}', [MenuController::class, 'update'])->name('menu.update');
        Route::patch('/menu/{id}/toggle', [MenuController::class, 'toggleStatus'])->name('menu.toggle');

        // Resep
        Route::get('/resep', [ResepController::class, 'index'])->name('resep.index');
        Route::post('/resep', [ResepController::class, 'store'])->name('resep.store');
        Route::put('/resep/{id}', [ResepController::class, 'update'])->name('resep.update');
        Route::delete('/resep/{id}', [ResepController::class, 'destroy'])->name('resep.destroy');

        // Tambah stok
        Route::get('/stok-masuk', [StokMasukController::class, 'index'])->name('stok-masuk.index');
        Route::post('/stok-masuk', [StokMasukController::class, 'store'])->name('stok-masuk.store');
        Route::post('/stok-masuk/penyesuaian', [StokMasukController::class, 'storePenyesuaian'])
            ->name('stok-masuk.penyesuaian');

        // Laporan
        Route::get('/laporan/penjualan', [LaporanController::class, 'penjualan'])->name('laporan.penjualan');
        Route::get('/laporan/jam-ramai', [LaporanController::class, 'jamRamai'])->name('laporan.jam-ramai');
        Route::get('/laporan/bahan-menipis', [LaporanController::class, 'bahanMenipis'])->name('laporan.bahan-menipis');
        Route::get('/laporan/margin', [LaporanController::class, 'margin'])->name('laporan.margin');
    });

// Semua rute di bawah ini khusus buat Kasir, mulai dari buat pesanan sampai ubah statusnya.
Route::middleware(['auth', 'role:Kasir'])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {

        Route::get('/pesanan/baru', [PesananKasirController::class, 'create'])->name('pesanan.create');
        Route::post('/pesanan/baru', [PesananKasirController::class, 'store'])->name('pesanan.store');
        Route::get('/pesanan', [PesananKasirController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{id}/edit', [PesananKasirController::class, 'edit'])->name('pesanan.edit');
        Route::put('/pesanan/{id}', [PesananKasirController::class, 'update'])->name('pesanan.update');
        Route::get('/pesanan/{id}', [PesananKasirController::class, 'show'])->name('pesanan.show');

        Route::patch('/pesanan/{id}/status', [PesananKasirController::class, 'ubahStatus'])->name('pesanan.ubah-status');
        Route::patch('/pesanan/{id}/batalkan', [PesananKasirController::class, 'batalkan'])->name('pesanan.batalkan');

        Route::get('/menu', [PesananKasirController::class, 'daftarMenu'])->name('menu.index');

        // Reset password pelanggan
        Route::get('/reset-password', [ResetPasswordController::class, 'index'])->name('reset-password');
        Route::put('/reset-password/{id}/email', [ResetPasswordController::class, 'updateEmail'])
            ->name('reset-password.email');
        Route::post('/reset-password/{id}', [ResetPasswordController::class, 'reset'])->name('reset-password.proses');
    });

// Area web pelanggan juga menjadi tujuan WebView pada aplikasi Android.
// Middleware ngecek akun sudah login dan kewajiban ganti password sudah kelar.
Route::middleware(['auth', 'role:Pelanggan', 'wajib.ganti.password'])
    ->prefix('pelanggan')
    ->name('pelanggan.')
    ->group(function () {

        Route::view('/ganti-password', 'pelanggan.ganti-password')->name('ganti-password');
        Route::post('/ganti-password', [AuthController::class, 'updatePassword'])->name('ganti-password.update');

        Route::view('/akun', 'pelanggan.akun')->name('akun');
        Route::put('/akun/email', [AuthController::class, 'updateCustomerEmail'])->name('akun.email');

        Route::get('/menu', [PesananPelangganController::class, 'menu'])->name('menu');
        Route::post('/pesanan', [PesananPelangganController::class, 'store'])->name('pesanan.store');
        Route::get('/pesanan', [PesananPelangganController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{id}', [PesananPelangganController::class, 'show'])->name('pesanan.show');
    });
