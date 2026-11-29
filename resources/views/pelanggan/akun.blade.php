@extends('layouts.pelanggan')

@section('title', 'Akun')

@section('content')
    {{-- Informasi ini berasal dari akun yang sedang terautentikasi, bukan parameter URL. --}}
    <h1>Akun Saya</h1>
    <section class="card">
        <p><strong>Nama</strong><br>{{ auth()->user()->nama }}</p>
        <p><strong>Nomor HP</strong><br>{{ auth()->user()->no_hp }}</p>
        <p><strong>Email</strong><br>{{ auth()->user()->email ?: 'Belum ditambahkan' }}</p>
        @if(auth()->user()->email)
            <p class="muted">
                {{ auth()->user()->hasVerifiedEmail() ? 'Email terverifikasi' : 'Email belum diverifikasi' }}
            </p>
        @endif
    </section>
    <section class="card">
        <h2>Email untuk pemulihan password</h2>
        <p class="muted">
            Email boleh dikosongkan.
            Tautan verifikasi dikirim sebelum email dapat dipakai untuk reset password.
        </p>
        <form action="{{ route('pelanggan.akun.email') }}" method="POST" class="grid">
            @csrf
            @method('PUT')
            <label>Email (opsional)
                <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}"
                       maxlength="254" autocomplete="email">
            </label>
            <button type="submit" class="full">Simpan Email</button>
        </form>
    </section>
    <a class="button" href="{{ route('pelanggan.ganti-password') }}">Ganti Password</a>
@endsection
