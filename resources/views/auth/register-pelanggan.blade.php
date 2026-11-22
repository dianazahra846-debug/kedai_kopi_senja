<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pelanggan - Kedai Kopi Senja</title>
    <style>
        body{margin:0;background:#fafaf9;color:#292524;font:16px/1.5 system-ui,sans-serif}
        main{max-width:440px;margin:8vh auto;padding:24px}
        form{background:white;border:1px solid #e7e5e4;border-radius:14px;padding:22px}
        label{display:block;margin:14px 0;font-weight:600;font-size:14px}
        input{display:block;width:100%;box-sizing:border-box;margin-top:5px;padding:11px;border:1px solid #d6d3d1;border-radius:8px;font:inherit}
        button{width:100%;padding:12px;border:0;border-radius:8px;background:#78350f;color:white;font:inherit;font-weight:700}
        a{color:#78350f}
        .error{background:#fee2e2;color:#991b1b;padding:12px;border-radius:8px}
    </style>
</head>
<body>
    <main>
        <!-- Pendaftaran membuat akun pelanggan; format nomor HP dan konfirmasi diperiksa server. -->
        <img src="{{ asset('images/kedai-kopi-senja.png') }}" alt="Logo Kedai Kopi Senja"
             style="display:block;width:96px;height:96px;object-fit:cover;border-radius:14px;margin:0 auto 16px">
        <h1>Kedai Kopi Senja</h1>
        <p>Buat akun pelanggan untuk memesan.</p>
        @if($errors->any())
            <div class="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form action="{{ route('pelanggan.register.post') }}" method="POST">
            @csrf
            <label>Nama<input name="nama" value="{{ old('nama') }}" maxlength="100" required autocomplete="name"></label>
            <label>Nomor HP<input name="no_hp" value="{{ old('no_hp') }}" inputmode="numeric" maxlength="15" pattern="[0-9]{10,15}" required autocomplete="tel"></label>
            <label>Email (opsional)<input type="email" name="email" value="{{ old('email') }}" maxlength="254" autocomplete="email"></label>
            <p>Email perlu diverifikasi sebelum bisa dipakai untuk reset password.</p>
            <label>Password<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
            <label>Konfirmasi password<input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></label>
            <button type="submit">Daftar</button>
        </form>
        <p>Sudah punya akun? <a href="{{ route('pelanggan.login') }}">Masuk</a></p>
    </main>
</body>
</html>
