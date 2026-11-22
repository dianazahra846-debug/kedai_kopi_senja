@extends('layouts.pelanggan')

@section('title', 'Struk '.$pesanan->kode_pesanan)

@section('content')
    {{-- Struk merender snapshot transaksi sehingga harga dan diskon sesuai saat pesanan dibuat. --}}
    <h1>Struk Pembayaran</h1>
    <p class="muted">{{ $pesanan->kode_pesanan }} · {{ $pesanan->created_at?->format('d/m/Y H:i') }}</p>
    <div class="card">
        <div class="row"><span>Status</span><strong>{{ $pesanan->status }}</strong></div>
        <div class="row"><span>Meja</span><span>{{ $pesanan->no_meja }}</span></div>
        <div class="row"><span>Pembayaran</span><span>{{ $pesanan->metode_bayar }}</span></div>
    </div>
    <div class="card">
        <h2>Rincian Menu</h2>
        <table>
            <thead><tr><th>Menu</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
            <tbody>
                {{-- Baris menu menampilkan ukuran, harga saat transaksi, dan diskon item bila ada. --}}
                @foreach($pesanan->detailPesanans as $detail)
                    <tr>
                        <td>
                            {{ $detail->menu?->nama_menu ?? 'Menu tidak tersedia' }}@if($detail->ukuran) ({{ $detail->ukuran }})@endif
                            <br><span class="muted">Rp {{ number_format((float) $detail->harga_satuan, 0, ',', '.') }} / item</span>
                            @if((float) $detail->diskon_item > 0)
                                <br><span class="muted">Diskon Happy Hour: -Rp {{ number_format((float) $detail->diskon_item, 0, ',', '.') }}</span>
                            @endif
                        </td>
                        <td>{{ $detail->jumlah }}</td>
                        <td>Rp {{ number_format((float) $detail->subtotal_item, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="row" style="margin-top:14px"><span>Subtotal</span><span>Rp {{ number_format((float) $pesanan->subtotal, 0, ',', '.') }}</span></div>
        @if((float) $pesanan->diskon > 0)
            <div class="row"><span>Diskon Happy Hour (20%)</span><span>-Rp {{ number_format((float) $pesanan->diskon, 0, ',', '.') }}</span></div>
            <div class="row"><span>Subtotal setelah diskon</span><span>Rp {{ number_format((float) $pesanan->subtotal - (float) $pesanan->diskon, 0, ',', '.') }}</span></div>
        @endif
        <div class="row"><span>Service charge</span><span>Rp {{ number_format((float) $pesanan->service, 0, ',', '.') }}</span></div>
        <div class="row"><span>Pajak</span><span>Rp {{ number_format((float) $pesanan->pajak, 0, ',', '.') }}</span></div>
        <div class="row" style="border-top:1px solid #e7e5e4;margin-top:10px;padding-top:10px;font-weight:800">
            <span>Total</span><span class="price">Rp {{ number_format((float) $pesanan->total, 0, ',', '.') }}</span>
        </div>
    </div>
    <a href="{{ route('pelanggan.pesanan.index') }}">Kembali ke pesanan saya</a>
@endsection
