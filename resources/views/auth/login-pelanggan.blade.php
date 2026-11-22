<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Pelanggan</title>
    @vite(['resources/js/app.js'])
    <!-- Tailwind CSS CDN untuk styling yang rapi -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 flex items-center justify-center min-h-screen">

    <!-- Form masuk pelanggan dipakai oleh website dan menjadi halaman awal WebView APK. -->
    <div class="w-full max-w-md bg-white p-8 rounded-xl shadow-md border border-slate-100">
        <div class="text-center mb-6">
            <img src="{{ asset('images/kedai-kopi-senja.png') }}" alt="Logo Kedai Kopi Senja"
                class="mx-auto mb-4 h-24 w-24 rounded-2xl object-cover shadow-sm">
            <h2 class="text-2xl font-bold text-slate-800">Login Pelanggan</h2>
            <p class="text-sm text-slate-500 mt-1">Silakan masukkan nomor HP dan password kamu</p>
        </div>

        @if (session('status') || session('success'))
            <div class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 text-sm rounded-lg">
                {{ session('status') ?? session('success') }}
            </div>
        @endif

        <!-- Laravel mengirim error validasi/autentikasi kembali ke halaman ini. -->
        @if ($errors->any())
            <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-600 text-sm rounded-lg">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Nomor HP dan password dikirim ke route pelanggan.login.post. -->
        <form action="{{ route('pelanggan.login.post') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor HP</label>
                <input type="text" name="no_hp" value="{{ old('no_hp') }}" inputmode="numeric"
                    maxlength="15" pattern="[0-9]{10,15}" required
                    placeholder="Contoh: 08123456789"
                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <input id="login-password" type="password" name="password" required
                    placeholder="••••••••"
                    class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                <button type="button" data-password-toggle aria-controls="login-password" aria-pressed="false"
                    aria-label="Tampilkan password" class="mt-2 text-sm font-semibold text-blue-700">
                    Tampilkan
                </button>
            </div>

            <button type="submit" 
                class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition duration-200 text-sm shadow-sm">
                Masuk
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-slate-600">
            Lupa password?
            <a href="{{ route('password.request') }}" class="font-semibold text-blue-700">Reset lewat email</a>
            atau minta Kasir membantu jika akun belum memiliki email.
        </p>

        <p class="mt-5 text-center text-sm text-slate-600">
            Belum punya akun?
            <a href="{{ route('pelanggan.register') }}" class="font-semibold text-blue-700">Daftar</a>
        </p>
    </div>

</body>
</html>