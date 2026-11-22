@extends('layouts.pelanggan')

@section('title', 'Pesanan Saya')

@section('content')
    {{-- Daftar ini sudah dibatasi controller ke pesanan milik pelanggan yang sedang login. --}}
    <div class="row">
        <div><h1>Pesanan Saya</h1><p class="muted">Pantau status pesanan Anda.</p></div>
        <a class="button" href="{{ route('pelanggan.menu') }}">Pesan Lagi</a>
    </div>
    {{-- Setiap kartu menuju struk transaksi yang bersangkutan. --}}
    @forelse($pesanans as $pesanan)
        <article class="card">
            <div class="row">
                <strong>{{ $pesanan->kode_pesanan }}</strong>
                <span class="badge">{{ $pesanan->status }}</span>
            </div>
            <p class="muted">{{ $pesanan->created_at?->format('d/m/Y H:i') }} · Meja {{ $pesanan->no_meja }}</p>
            <p class="price">Rp {{ number_format((float) $pesanan->total, 0, ',', '.') }}</p>
            <a href="{{ route('pelanggan.pesanan.show', $pesanan->id_pesanan) }}">Lihat struk</a>
        </article>
    @empty
        <div class="card">Anda belum memiliki pesanan.</div>
    @endforelse
@endsection
