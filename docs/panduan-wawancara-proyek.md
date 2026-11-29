# Panduan latihan wawancara

Dokumen ini dipakai buat latihan menjawab pertanyaan tentang website dan aplikasi Android Kedai Kopi Senja. Ceritakan pakai bahasa sendiri, jangan dibaca mentah, dan tunjukkan bagian kode yang dimaksud.

## Cerita singkat proyek

Kedai Kopi Senja adalah aplikasi kasir dan pemesanan untuk kedai kopi. Ada tiga jenis pengguna:

- Pelanggan bisa daftar, login, lihat menu, buat pesanan, lihat riwayat, dan ganti data akun.
- Kasir bisa buat pesanan, ubah status pesanan, lihat menu, dan bantu reset password pelanggan.
- Manajer bisa mengatur bahan, resep, menu, stok masuk, penyesuaian stok, laporan, dan katalog CSV.

Website dibangun pakai Laravel dan database. Android-nya memakai WebView, jadi APK membungkus halaman pelanggan dari website. APK tidak punya tabel atau logika stok sendiri; data tetap diproses oleh Laravel.

## Alur website dari browser

1. Browser membuka alamat, misalnya `http://192.168.x.x:8000`.
2. `public/index.php` menerima request dan mengarahkannya ke Laravel.
3. Laravel mencocokkan URL di `routes/web.php`.
4. Route memanggil middleware untuk mengecek login, peran, atau kewajiban ganti password.
5. Controller menerima request, menjalankan validasi, dan memanggil model atau service.
6. Model mengakses tabel database lewat Eloquent.
7. Service menjalankan proses rumit, misalnya hitung pesanan dan ubah stok.
8. Controller mengirim data ke Blade dan Blade mengubahnya jadi HTML.
9. Browser menampilkan hasilnya dan mengirim input berikutnya lewat form.

Kalimat gampang: **browser meminta halaman, route memilih tujuan, middleware memeriksa hak, controller mengatur alurnya, model ambil/simpan data, Blade menampilkan halaman.**

## Alur saat pelanggan login

1. Pelanggan membuka `/pelanggan/login`.
2. Route mengarah ke `AuthController::showLoginPelanggan()`.
3. Form mengirim nomor HP dan password ke `AuthController::loginPelanggan()`.
4. Controller mencari akun Pelanggan berdasarkan nomor HP.
5. Password yang disimpan berbentuk hash, lalu dicek dengan `Hash::check()`.
6. Kalau benar, Laravel membuat sesi baru dan meregenerasi session ID.
7. Kalau akun masih wajib ganti password, pelanggan diarahkan ke halaman ganti password.
8. Kalau sudah aman, pelanggan diarahkan ke daftar menu.

`RoleMiddleware` memastikan user cuma boleh masuk halaman yang sesuai perannya. `WajibGantiPasswordMiddleware` membatasi akun yang belum menyelesaikan pergantian password.

## Alur saat membuat pesanan

1. Kasir atau pelanggan memilih menu, jumlah, dan ukuran.
2. Request dikirim ke controller.
3. Controller melakukan validasi dasar dan memanggil `PesananService`.
4. Service mengunci data menu supaya harga dan status tidak berubah di tengah transaksi.
5. Service menghitung harga, diskon, ukuran Large, service, pajak, dan total.
6. Service menjumlahkan kebutuhan bahan dari semua item.
7. Stok bahan diperiksa supaya tidak kurang.
8. Semua perubahan disimpan dalam satu transaksi database.
9. Kalau satu proses gagal, transaksi dibatalkan supaya data tidak setengah tersimpan.

Perhitungan pesanan pelanggan dan kasir dipakai dari service yang sama. Jadi cara hitung stok dan total tidak dibuat berbeda-beda.

## Alur stok dan bahan

- `Bahan` menyimpan stok, satuan, stok minimum, dan harga bahan.
- `Resep` mencatat bahan apa saja yang dibutuhkan untuk membuat satu menu.
- `StokMasuk` mencatat pembelian yang menambah stok.
- `PenyesuaianStok` mencatat koreksi opname atau bahan rusak.
- `PesananService` mengurangi stok saat pesanan dibuat atau diperbarui.
- Saat pesanan dibatalkan, bahan yang sudah dipakai dikembalikan.

## Alur APK

1. Android membuka `MainActivity`.
2. `MainActivity` membaca `base_url` dari `res/values/strings.xml`.
3. WebView mengaktifkan JavaScript dan DOM storage.
4. WebView membuka `/pelanggan/login`.
5. Pengguna login lewat halaman Laravel.
6. Navigasi di dalam APK dibatasi supaya cuma boleh masuk domain atau jalur yang ditentukan.
7. Tombol kembali HP memakai riwayat WebView.
8. Kalau jaringan gagal, WebView menampilkan pesan dan tombol coba lagi.

APK menyimpan alamat server saat build. Karena itu, mengganti `.env` saja belum mengubah alamat APK. Kalau alamat server berubah, nilai `base_url` harus diubah lalu APK dibangun ulang.

## Contoh jawaban wawancara

### Kenapa pakai MVC?

MVC dipakai supaya tanggung jawab kode tidak bercampur. Model ngurus data dan relasi, Controller ngatur alur request, dan View atau Blade menampilkan halaman.

### Kenapa pakai Service?

Aturan pesanan cukup kompleks, jadi hitung harga dan ubah stok dipisahkan ke `PesananService`. Controller tetap simpel dan alur Kasir maupun pelanggan bisa pakai perhitungan yang sama.

### Bagaimana keamanan login?

Password disimpan dengan hash, bukan teks asli. Laravel mengecek password dengan `Hash::check()`. Setelah login, sesi dibuat ulang. Rute juga dilindungi middleware berdasarkan peran. Pelanggan cuma boleh melihat pesanan miliknya sendiri.

### Bagaimana cegah stok negatif?

Data stok dikunci sebelum dihitung. Service menjumlahkan kebutuhan bahan, membandingkannya dengan stok, lalu menyimpan pesanan dan perubahan stok dalam satu transaksi. Kalau proses gagal, semua perubahan dibatalkan.

### Kenapa email verifikasi bisa masuk Mailpit?

Mailpit dipakai untuk pengujian lokal. Laravel mengirim email ke SMTP Mailpit lewat port `1025`, lalu pesan bisa dilihat di tampilan web lewat port `8025`. Untuk produksi, setting mail harus diarahkan ke SMTP yang benar.

### Kenapa APK pakai WebView?

Supaya website pelanggan dan APK memakai tampilan serta fitur yang sama. Jadi perubahan pada Laravel tidak perlu dibuat dua kali. Kekurangannya, aplikasi bergantung pada alamat server dan koneksi jaringan.

### Bedanya controller dan service?

Controller menerima request, melakukan validasi dasar, memanggil service atau model, lalu mengembalikan response. Service menyimpan aturan bisnis yang kompleks agar tidak berulang dan bisa dipakai beberapa controller.

### Apa yang terjadi saat user tekan tombol simpan pesanan?

Browser mengirim form ke route POST. Middleware memeriksa login dan peran. Controller memvalidasi item. `PesananService` menghitung harga, mengecek stok, menyimpan transaksi, lalu mengembalikan pesan sukses atau error. Blade menampilkan hasil lewat redirect dan session message.

## Pertanyaan yang sering ditanyakan penguji

1. Apa fitur utama proyek ini?
2. Ada berapa jenis pengguna dan apa hak masing-masing?
3. Jelaskan satu request dari browser sampai database.
4. Bagaimana alur login disimpan dan diamankan?
5. Kenapa perhitungan pesanan ada di service?
6. Bagaimana stok bahan berkurang dan bertambah?
7. Bagaimana pelanggan dibatasi agar tidak melihat pesanan orang lain?
8. Apa saja migration dan relasi database utama?
9. Bagaimana APK terhubung ke website?
10. Apa beda `localhost`, `127.0.0.1`, dan IP LAN?
11. Kenapa mengubah `.env` tidak mengubah alamat APK lama?
12. Apa fungsi Mailpit dan bagaimana Laravel mengirim email ke sana?
13. Masalah apa yang pernah ditemukan dan bagaimana cara membetulkannya?

## Pertanyaan jebakan dan jawaban singkat

- **Bagaimana kalau dua kasir ubah pesanan yang sama?** Ada kunci pesanan dan pemeriksaan status supaya perubahan aman.
- **Bagaimana kalau stok tidak cukup?** Pesanan tidak disimpan dan aplikasi mengembalikan pesan bahwa stok kurang.
- **Bagaimana kalau transaksi gagal di tengah jalan?** Laravel memakai transaksi database, jadi perubahan setengah jadi dibatalkan.
- **Bagaimana kalau user coba akses halaman Manajer sebagai Pelanggan?** Middleware peran menolak request sebelum controller dijalankan.
- **Bagaimana kalau aplikasi Android kehilangan koneksi?** WebView menampilkan pesan kegagalan dan tombol coba lagi.
- **Bagaimana aplikasi membedakan size Large?** Server menghitung tambahan harga Large, bukan mempercayai harga yang dikirim browser.
- **Bagaimana reset password pelanggan?** Kasir atau sistem membuat password sementara dan menandai akun harus ganti password saat login berikutnya.
