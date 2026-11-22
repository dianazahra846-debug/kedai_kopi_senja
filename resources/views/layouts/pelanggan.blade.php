<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#451a03">
    <title>@yield('title', 'Pelanggan') - Kedai Kopi Senja</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #fafaf9; color: #292524; font: 16px/1.5 system-ui, sans-serif; }
        header { background: #451a03; color: white; padding: 14px 18px; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: 52px; height: 52px; border-radius: 10px; object-fit: cover; }
        header strong { display: block; font-size: 19px; }
        header nav { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 10px; }
        header a { color: #fde68a; text-decoration: none; font-size: 14px; }
        .logout { border: 0; background: transparent; color: #fde68a; font: inherit; padding: 0; }
        main { width: min(100% - 24px, 760px); margin: 24px auto 48px; }
        h1 { font-size: 25px; line-height: 1.25; margin: 0 0 6px; }
        h2 { font-size: 18px; margin: 0 0 12px; }
        p { margin: 6px 0; }
        .muted { color: #78716c; font-size: 14px; }
        .card { background: white; border: 1px solid #e7e5e4; border-radius: 14px; padding: 16px; margin: 14px 0; }
        .grid { display: grid; gap: 12px; }
        label { display: block; font-size: 14px; font-weight: 600; }
        input, select { width: 100%; margin-top: 5px; border: 1px solid #d6d3d1; border-radius: 8px; padding: 11px 12px; font: inherit; }
        input[type=checkbox], input[type=radio] { width: auto; margin: 0 8px 0 0; }
        button, .button { display: inline-block; border: 0; border-radius: 9px; background: #78350f; color: white; padding: 12px 16px; font: inherit; font-weight: 700; text-decoration: none; text-align: center; }
        button:disabled { background: #a8a29e; }
        .full { width: 100%; }
        .row { display: flex; justify-content: space-between; gap: 12px; align-items: center; }
        .notice { border-radius: 9px; padding: 12px 14px; margin: 12px 0; }
        .success { background: #dcfce7; color: #166534; }
        .warning { background: #fef3c7; color: #92400e; }
        .error { background: #fee2e2; color: #991b1b; }
        .badge { display: inline-block; border-radius: 99px; background: #f5f5f4; padding: 3px 9px; font-size: 12px; }
        .price { color: #78350f; font-weight: 800; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px 6px; text-align: left; border-bottom: 1px solid #e7e5e4; }
        @media (min-width: 600px) { .grid.two { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    </style>
</head>
<body>
    <header>
        {{-- Navigasi hanya ditampilkan untuk sesi yang sudah masuk; keluar mengirim POST agar sesi aman. --}}
        <div class="brand">
            <img src="{{ asset('images/kedai-kopi-senja.png') }}" alt="Logo Kedai Kopi Senja">
            <strong>Kedai Kopi Senja</strong>
        </div>
        @auth
            <nav aria-label="Navigasi pelanggan">
                <a href="{{ route('pelanggan.menu') }}">Menu</a>
                <a href="{{ route('pelanggan.pesanan.index') }}">Pesanan Saya</a>
                <a href="{{ route('pelanggan.akun') }}">Akun</a>
                <form action="{{ route('logout') }}" method="POST"
                      onsubmit="return confirm('Apakah Anda yakin ingin keluar dari akun?')">
                    @csrf
                    <button class="logout" type="submit">Keluar</button>
                </form>
            </nav>
        @endauth
    </header>
    <main>
        {{-- Pesan hasil proses dan validasi dipusatkan di layout agar tampil di seluruh halaman pelanggan. --}}
        @if(session('success')) <div class="notice success">{{ session('success') }}</div> @endif
        @if(session('warning')) <div class="notice warning">{{ session('warning') }}</div> @endif
        @if($errors->any())
            <div class="notice error"><ul style="margin:0;padding-left:20px">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul></div>
        @endif
        @yield('content')
    </main>
</body>
</html>
