@extends('layouts.pelanggan')

@section('title', 'Ganti Password')

@section('content')
    {{-- Form pelanggan memakai endpoint khusus pelanggan dan aturan validasi yang sama dengan staf. --}}
    <h1>Ganti Password</h1>
    <p class="muted">Gunakan password lama untuk mengatur password baru.</p>
    <form action="{{ route('pelanggan.ganti-password.update') }}" method="POST" class="card">
        @csrf
        <label>Password lama<input type="password" name="password_lama" required autocomplete="current-password"></label>
        <label>Password baru<input type="password" name="password_baru" minlength="8" required autocomplete="new-password"></label>
        <label>Konfirmasi password baru<input type="password" name="password_baru_confirmation" minlength="8" required autocomplete="new-password"></label>
        <button type="submit" class="full">Simpan Password Baru</button>
    </form>
@endsection
