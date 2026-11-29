
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - Kedai Kopi Senja</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="staff-theme bg-stone-100 min-h-screen">

    {{-- Layout bersama untuk area internal; isi halaman spesifik disisipkan melalui @yield. --}}
    <div class="min-h-screen flex flex-col">

        <!-- Bagian atas -->
        <header class="bg-amber-950 text-white px-6 py-4 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/kedai-kopi-senja.png') }}" alt=""
                     class="h-12 w-12 rounded-lg object-cover">
                <div>
                <h1 class="text-xl font-bold">☕ Kedai Kopi Senja</h1>
                <p class="text-xs text-amber-200">Sistem Manajemen Kedai Kopi</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="text-right">
                    <p class="font-semibold">{{ auth()->user()->nama ?? auth()->user()->name }}</p>
                    <p class="text-xs text-amber-200">
                        {{ auth()->user()->role }}
                    </p>
                </div>

                <form action="{{ route('logout') }}" method="POST"
                      data-confirm="Yakin ingin keluar dari akun Anda?">
                    @csrf
                    <button type="submit"
                        class="bg-amber-800 hover:bg-amber-700 px-4 py-2 rounded-lg text-sm">
                        Logout
                    </button>
                </form>
            </div>
        </header>

        <div class="flex flex-1">

            <!-- Menu navigasi berubah sesuai peran yang telah lolos middleware. -->
            <aside class="w-64 bg-white border-r border-stone-200 p-5">
                <p class="text-xs font-bold text-stone-400 uppercase mb-4">
                    Navigasi
                </p>

                <nav class="space-y-2">
                    <a href="{{ route('akun.password') }}"
                       class="block p-3 rounded-lg hover:bg-amber-50">
                        Ganti Password
                    </a>

                    @if(auth()->user()->role === 'Manajer')
                        <a href="{{ route('manajer.import-csv.index') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Import CSV Menu & Bahan
                        </a>

                        <a href="{{ route('manajer.bahan.index') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Kelola Bahan
                        </a>

                        <a href="{{ route('manajer.menu.index') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Kelola Menu
                        </a>

                        <a href="{{ route('manajer.resep.index') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Kelola Resep
                        </a>

                        <a href="{{ route('manajer.stok-masuk.index') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Stok Masuk & Pembelian
                        </a>

                        <a href="{{ route('manajer.harga-bahan') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Harga Bahan Supplier
                        </a>

                        <a href="{{ route('manajer.laporan.penjualan') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Laporan Penjualan
                        </a>

                        <a href="{{ route('manajer.laporan.jam-ramai') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Laporan Jam Ramai
                        </a>

                        <a href="{{ route('manajer.laporan.bahan-menipis') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Laporan Bahan Menipis
                        </a>

                        <a href="{{ route('manajer.laporan.margin') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Laporan Margin
                        </a>

                    @elseif(auth()->user()->role === 'Kasir')
                        <a href="{{ route('kasir.pesanan.index') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Daftar Pesanan
                        </a>

                        <a href="{{ route('kasir.pesanan.create') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Buat Pesanan
                        </a>

                        <a href="{{ route('kasir.menu.index') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Daftar Menu
                        </a>

                        <a href="{{ route('kasir.reset-password') }}"
                           class="block p-3 rounded-lg hover:bg-amber-50">
                            Reset Password
                        </a>
                    @endif

                </nav>
            </aside>

            <!-- Notifikasi dan isi controller ditampilkan di area utama halaman staf. -->
            <main class="flex-1 p-8">

                @if(session('success'))
                    <div class="bg-green-100 text-green-800 p-3 rounded-lg mb-5">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('warning'))
                    <div class="bg-yellow-100 text-yellow-800 p-3 rounded-lg mb-5">
                        {{ session('warning') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="bg-red-100 text-red-800 p-3 rounded-lg mb-5">
                        <ul class="list-disc list-inside">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')

            </main>
        </div>
    </div>

</body>
</html>
