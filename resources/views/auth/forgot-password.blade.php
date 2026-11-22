<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Pelanggan</title>
    <style>
        body{margin:0;background:#fafaf9;color:#292524;font:16px/1.5 system-ui,sans-serif}
        main{max-width:440px;margin:8vh auto;padding:24px}
        form{background:white;border:1px solid #e7e5e4;border-radius:14px;padding:22px}
        label{display:block;margin:14px 0;font-weight:600;font-size:14px}
        input{display:block;width:100%;box-sizing:border-box;margin-top:5px;padding:11px;border:1px solid #d6d3d1;border-radius:8px;font:inherit}
        button{width:100%;padding:12px;border:0;border-radius:8px;background:#78350f;color:white;font:inherit;font-weight:700}
        a{color:#78350f}
        .notice{background:#dcfce7;color:#166534;padding:12px;border-radius:8px}
        .error{background:#fee2e2;color:#991b1b;padding:12px;border-radius:8px}
    </style>
</head>
<body>
    <main>
        <h1>Reset Password</h1>
        <p>Masukkan email yang sudah diverifikasi pada akun pelanggan.</p>

        @if(session('status'))
            <div class="notice">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form action="{{ route('password.email') }}" method="POST">
            @csrf
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" maxlength="254" required autocomplete="email">
            </label>
            <button type="submit">Kirim Tautan Reset</button>
        </form>

        <p><a href="{{ route('pelanggan.login') }}">Kembali ke Login</a></p>
    </main>
</body>
</html>
