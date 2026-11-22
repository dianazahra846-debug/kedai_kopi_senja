@extends('layouts.pelanggan')

@section('title', 'Akun')

@section('content')
    {{-- Informasi ini berasal dari akun yang sedang terautentikasi, bukan parameter URL. --}}
    <h1>Akun Saya</h1>
    <section class="card">
        <p><strong>Nama</strong><br>{{ auth()->user()->nama }}</p>
        <p><strong>Nomor HP</strong><br>{{ auth()->user()->no_hp }}</p>
    </section>
    <a class="button" href="{{ route('pelanggan.ganti-password') }}">Ganti Password</a>
@endsection
