
@extends('layouts.staf')

@section('title', 'Reset Password Pelanggan')

@section('content')

{{-- Alur reset mencari pelanggan, meminta konfirmasi Kasir, lalu menampilkan sandi sementara sekali proses. --}}
<div class="mb-8">
    <h2 class="text-2xl font-bold text-stone-800">
        Reset Password Pelanggan
    </h2>
    <p class="text-stone-500 mt-1">
        Bantu pelanggan yang lupa password akun mereka.
    </p>
</div>

<div class="max-w-2xl space-y-6">

    {{-- Pencarian menggunakan nomor HP; pemeriksaan peran Pelanggan dilakukan di controller. --}}
    <div class="bg-white border border-stone-200 rounded-xl p-6 shadow-sm">

        <h3 class="font-bold text-lg text-stone-800 mb-4">
            Cari Akun Pelanggan
        </h3>

        <form action="{{ route('kasir.reset-password') }}"
              method="GET">

            <label class="block text-sm font-medium text-stone-700 mb-2">
                Nomor HP Pelanggan
            </label>

            <div class="flex flex-col sm:flex-row gap-3">

                <input type="text"
                       name="no_hp"
                       value="{{ request('no_hp') }}"
                       placeholder="Masukkan nomor HP pelanggan"
                       required
                       class="flex-1 border border-stone-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-amber-700 outline-none">

                <button type="submit"
                        class="bg-amber-900 hover:bg-amber-800 text-white px-5 py-3 rounded-lg font-semibold">
                    Cari Pelanggan
                </button>

            </div>

        </form>

    </div>

    {{-- Hasil hanya dirender setelah controller menemukan akun pelanggan yang cocok. --}}
    @if($pelanggan)

        <div class="bg-white border border-stone-200 rounded-xl p-6 shadow-sm">

            <h3 class="font-bold text-lg text-stone-800 mb-5">
                Data Pelanggan Ditemukan
            </h3>

            <div class="space-y-3 text-sm mb-6">

                <div class="flex justify-between gap-4">
                    <span class="text-stone-500">Nama</span>
                    <span class="font-semibold text-stone-800">
                        {{ $pelanggan->nama }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-stone-500">Nomor HP</span>
                    <span class="font-semibold text-stone-800">
                        {{ $pelanggan->no_hp }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-stone-500">Role</span>
                    <span class="font-semibold text-stone-800">
                        {{ $pelanggan->role }}
                    </span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-stone-500">Email</span>
                    <span class="font-semibold text-stone-800">
                        {{ $pelanggan->email ?: 'Belum ditambahkan' }}
                    </span>
                </div>
                @if($pelanggan->email)
                    <div class="flex justify-between gap-4">
                        <span class="text-stone-500">Status email</span>
                        <span class="font-semibold text-stone-800">
                            {{ $pelanggan->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum diverifikasi' }}
                        </span>
                    </div>
                @endif

            </div>

            {{-- Staf boleh memperbarui email; pelanggan harus mengonfirmasi tautan sebelum reset mandiri. --}}
            <form action="{{ route('kasir.reset-password.email', $pelanggan->id_user) }}"
                  method="POST"
                  class="mb-6 space-y-3">
                @csrf
                @method('PUT')
                <label class="block text-sm font-medium text-stone-700">
                    Email pelanggan (opsional)
                    <input type="email"
                           name="email"
                           value="{{ old('email', $pelanggan->email) }}"
                           maxlength="254"
                           class="mt-1 w-full border border-stone-300 rounded-lg px-4 py-3">
                </label>
                <button type="submit"
                        class="w-full bg-amber-900 hover:bg-amber-800 text-white py-3 rounded-lg font-semibold">
                    Simpan Email Pelanggan
                </button>
            </form>

            <form action="{{ route('kasir.reset-password.proses', $pelanggan->id_user) }}"
                  method="POST"
                  onsubmit="return confirm('Yakin ingin mereset password pelanggan ini?')">

                @csrf

                <button type="submit"
                        class="w-full bg-red-700 hover:bg-red-800 text-white py-3 rounded-lg font-semibold">
                    Reset Password Pelanggan
                </button>

            </form>

        </div>

    @endif

    {{-- Sandi sementara berasal dari flash session dan wajib diganti setelah login berikutnya. --}}
    @if(session('password_sementara'))

        <div class="bg-green-50 border border-green-200 rounded-xl p-6">

            <h3 class="text-lg font-bold text-green-800 mb-3">
                Password Berhasil Direset!
            </h3>

            <p class="text-sm text-green-700 mb-4">
                Berikan password sementara berikut kepada pelanggan.
                Pelanggan wajib mengganti password setelah login.
            </p>

            <div class="bg-white border border-green-200 rounded-lg p-4 flex items-center justify-between gap-3">

                <span id="passwordSementara"
                      class="font-mono font-bold text-lg text-stone-800">
                    {{ session('password_sementara') }}
                </span>

                <button type="button"
                        onclick="navigator.clipboard.writeText(document.getElementById('passwordSementara').textContent.trim())"
                        class="bg-green-700 hover:bg-green-800 text-white px-4 py-2 rounded-lg text-sm">
                    Salin
                </button>

            </div>

            <p class="text-xs text-green-700 mt-3">
                Nomor HP: {{ session('no_hp_reset') }}
            </p>

        </div>

    @endif

</div>

@endsection
