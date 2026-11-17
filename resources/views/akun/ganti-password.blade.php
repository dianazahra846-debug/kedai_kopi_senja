@extends('layouts.staf')

@section('title', 'Ganti Password')

@section('content')
    <div class="mx-auto max-w-xl rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <h2 class="mb-2 text-2xl font-bold text-stone-800">Ganti Password</h2>
        <p class="mb-6 text-stone-500">Gunakan password lama untuk mengatur password baru.</p>
        <form action="{{ route('akun.password.update') }}" method="POST" class="space-y-4">
            @csrf
            <label class="block text-sm font-medium">Password lama
                <input type="password" name="password_lama" required autocomplete="current-password"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>
            <label class="block text-sm font-medium">Password baru
                <input type="password" name="password_baru" required minlength="8" autocomplete="new-password"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>
            <label class="block text-sm font-medium">Konfirmasi password baru
                <input type="password" name="password_baru_confirmation" required minlength="8" autocomplete="new-password"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>
            <button class="rounded-lg bg-amber-900 px-5 py-3 font-semibold text-white">Simpan Password Baru</button>
        </form>
    </div>
@endsection
