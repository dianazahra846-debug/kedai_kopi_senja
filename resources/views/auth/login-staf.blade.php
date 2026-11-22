
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Staf - Kedai Kopi Senja</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @vite(['resources/js/app.js'])
</head>

<body class="min-h-screen bg-stone-100 flex items-center justify-center px-4">

    <!-- Form staf menerima username; controller membatasi login ke Kasir atau Manajer. -->
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">

        <div class="text-center mb-8">
            <img src="{{ asset('images/kedai-kopi-senja.png') }}" alt="Logo Kedai Kopi Senja"
                 class="mx-auto mb-4 h-28 w-28 rounded-2xl object-cover shadow-sm">
            <h1 class="text-3xl font-bold text-amber-950">
                Kedai Kopi Senja
            </h1>

            <p class="text-stone-500 mt-2">
                Sistem Manajemen Kafe
            </p>

            <p class="text-sm text-stone-400 mt-1">
                Login khusus Manajer dan Kasir
            </p>
        </div>

        {{-- Pesan dari validasi atau autentikasi ditampilkan tanpa mengganti isian form. --}}
        @if ($errors->any())
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-5 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        @if (session('success'))
            <div class="bg-green-100 text-green-700 p-3 rounded-lg mb-5 text-sm">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST">
            @csrf

            <div class="mb-5">
                <label class="block text-sm font-medium text-stone-700 mb-2">
                    Username
                </label>

                <input
                    type="text"
                    name="username"
                    value="{{ old('username') }}"
                    placeholder="Masukkan username"
                    required
                    autofocus
                    class="w-full border border-stone-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-amber-800"
                >
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-stone-700 mb-2">
                    Password
                </label>

                <input
                    id="login-password"
                    type="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                    class="w-full border border-stone-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-amber-800"
                >
                <button type="button" data-password-toggle aria-controls="login-password" aria-pressed="false"
                        aria-label="Tampilkan password"
                        class="mt-2 text-sm font-semibold text-amber-900 hover:text-amber-800">
                    Tampilkan
                </button>
            </div>

            <button
                type="submit"
                class="w-full bg-amber-950 hover:bg-amber-900 text-white font-semibold py-3 rounded-lg transition"
            >
                Masuk
            </button>
        </form>

        <div class="text-center mt-6">
            <p class="text-xs text-stone-400">
                Kedai Kopi Senja &copy; 2026
            </p>
        </div>

    </div>

</body>
</html>
