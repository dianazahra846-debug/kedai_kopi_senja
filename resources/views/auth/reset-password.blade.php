<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Password Baru</title>
    <style>
        body{margin:0;background:#fafaf9;color:#292524;font:16px/1.5 system-ui,sans-serif}
        main{max-width:440px;margin:8vh auto;padding:24px}
        form{background:white;border:1px solid #e7e5e4;border-radius:14px;padding:22px}
        label{display:block;margin:14px 0;font-weight:600;font-size:14px}
        input{display:block;width:100%;box-sizing:border-box;margin-top:5px;padding:11px;border:1px solid #d6d3d1;border-radius:8px;font:inherit}
        button{width:100%;padding:12px;border:0;border-radius:8px;background:#78350f;color:white;font:inherit;font-weight:700}
        .error{background:#fee2e2;color:#991b1b;padding:12px;border-radius:8px}
    </style>
</head>
<body>
    <main>
        <h1>Buat Password Baru</h1>
        <p>Gunakan password minimal 8 karakter.</p>

        @if($errors->any())
            <div class="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form action="{{ route('password.update') }}" method="POST">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>Email
                <input type="email" name="email" value="{{ old('email', $email) }}" maxlength="254" required autocomplete="email">
            </label>
            <label>Password baru
                <input type="password" name="password" minlength="8" required autocomplete="new-password">
            </label>
            <label>Konfirmasi password baru
                <input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
            </label>
            <button type="submit">Simpan Password Baru</button>
        </form>
    </main>
</body>
</html>
