
@extends('layouts.staf')

@section('title', 'Detail Pesanan')

@section('content')

{{-- Halaman detail menampilkan ringkasan transaksi dan menyediakan aksi sesuai status pesanan. --}}
<div class="mb-7">
    <a href="{{ route('kasir.pesanan.index') }}"
       class="text-amber-800 hover:text-amber-950 text-sm">
        ← Kembali ke Daftar Pesanan
    </a>

    <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mt-3">
        <div>
            <h2 class="text-2xl font-bold text-stone-800">
                Detail Pesanan {{ $pesanan->kode_pesanan }}
            </h2>

            <p class="text-stone-500 mt-1">
                Informasi lengkap transaksi Kedai Kopi Senja.
            </p>
        </div>

        @php
            $warnaStatus = [
                'Baru' => 'bg-blue-100 text-blue-700',
                'Diproses' => 'bg-yellow-100 text-yellow-700',
                'Selesai' => 'bg-green-100 text-green-700',
                'Dibatalkan' => 'bg-red-100 text-red-700',
            ];
        @endphp

        <div class="flex items-center gap-3 no-print">
            <span class="px-4 py-2 rounded-full text-sm font-bold {{ $warnaStatus[$pesanan->status] ?? 'bg-stone-100 text-stone-700' }}">
                {{ $pesanan->status }}
            </span>

            <button type="button"
                    onclick="window.print()"
                    class="bg-amber-900 hover:bg-amber-800 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                Cetak Struk
            </button>
        </div>
    </div>
</div>

{{-- Identitas transaksi membantu Kasir memastikan pesanan, meja, dan cara bayar yang benar. --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">

    <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-sm">
        <p class="text-sm text-stone-500">Nomor Pesanan</p>
        <h3 class="text-xl font-bold text-amber-950 mt-2">
            {{ $pesanan->kode_pesanan }}
        </h3>
    </div>

    <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-sm">
        <p class="text-sm text-stone-500">Nomor Meja</p>
        <h3 class="text-xl font-bold text-stone-800 mt-2">
            Meja {{ $pesanan->no_meja }}
        </h3>
    </div>

    <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-sm">
        <p class="text-sm text-stone-500">Metode Pembayaran</p>
        <h3 class="text-xl font-bold text-stone-800 mt-2">
            {{ $pesanan->metode_bayar }}
        </h3>
    </div>

</div>

{{-- Rincian item menggunakan snapshot harga dan diskon yang tersimpan di database. --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <div class="lg:col-span-2 bg-white border border-stone-200 rounded-xl shadow-sm overflow-hidden">

        <div class="p-5 border-b border-stone-200">
            <h3 class="text-lg font-bold text-stone-800">
                Rincian Menu
            </h3>
        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-sm text-left">

                <thead class="bg-stone-50 text-stone-600">
                    <tr>
                        <th class="p-4">Nama Menu</th>
                        <th class="p-4">Harga Satuan</th>
                        <th class="p-4">Jumlah</th>
                        <th class="p-4">Subtotal</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-stone-100">

                    @forelse($pesanan->detailPesanans as $detail)

                        <tr>
                            <td class="p-4 font-medium text-stone-800">
                                {{ $detail->menu->nama_menu ?? 'Menu tidak ditemukan' }}
                                @if($detail->ukuran)
                                    <span class="text-stone-500">({{ $detail->ukuran }})</span>
                                @endif
                                @if((float) $detail->diskon_item > 0)
                                    <span class="block text-xs font-normal text-green-700">
                                        Diskon Happy Hour: -Rp {{ number_format((float) $detail->diskon_item, 0, ',', '.') }}
                                    </span>
                                @endif
                            </td>

                            <td class="p-4">
                                Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}
                            </td>

                            <td class="p-4">
                                {{ $detail->jumlah }}
                            </td>

                            <td class="p-4 font-semibold">
                                Rp {{ number_format($detail->subtotal_item, 0, ',', '.') }}
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="4" class="p-8 text-center text-stone-400">
                                Tidak ada detail menu pada pesanan ini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="p-5 border-t border-stone-200 text-sm text-stone-500">
            Waktu pesanan:
            {{ $pesanan->created_at?->format('d-m-Y H:i') ?? '-' }}
        </div>

    </div>

    {{-- Total pembayaran memisahkan subtotal, diskon, service, dan pajak sesuai perhitungan server. --}}
    <div class="space-y-6">

        <div class="bg-white border border-stone-200 rounded-xl p-6 shadow-sm">

            <h3 class="font-bold text-lg text-stone-800 mb-5">
                Ringkasan Pembayaran
            </h3>

            <div class="space-y-4 text-sm">

                <div class="flex justify-between">
                    <span class="text-stone-500">Subtotal</span>
                    <span class="font-medium">
                        Rp {{ number_format($pesanan->subtotal, 0, ',', '.') }}
                    </span>
                </div>

                @if((float) $pesanan->diskon > 0)
                    <div class="flex justify-between">
                        <span class="text-stone-500">Diskon Happy Hour (20%)</span>
                        <span class="font-medium text-green-700">
                            -Rp {{ number_format((float) $pesanan->diskon, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex justify-between">
                        <span class="text-stone-500">Subtotal setelah diskon</span>
                        <span class="font-medium">
                            Rp {{ number_format((float) $pesanan->subtotal - (float) $pesanan->diskon, 0, ',', '.') }}
                        </span>
                    </div>
                @endif

                <div class="flex justify-between">
                    <span class="text-stone-500">Service</span>
                    <span class="font-medium">
                        Rp {{ number_format($pesanan->service, 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex justify-between">
                    <span class="text-stone-500">Pajak</span>
                    <span class="font-medium">
                        Rp {{ number_format($pesanan->pajak, 0, ',', '.') }}
                    </span>
                </div>

                <div class="border-t border-stone-200 pt-4 flex justify-between text-base">
                    <span class="font-bold text-stone-800">Total</span>
                    <span class="font-bold text-amber-950">
                        Rp {{ number_format($pesanan->total, 0, ',', '.') }}
                    </span>
                </div>

            </div>

        </div>

        {{-- Perubahan status berurutan; pembatalan tersedia hanya saat pesanan masih Baru. --}}
        <div class="bg-white border border-stone-200 rounded-xl p-6 shadow-sm">

            <h3 class="font-bold text-lg text-stone-800 mb-4">
                Aksi Pesanan
            </h3>

            @if(in_array($pesanan->status, ['Baru', 'Diproses'], true))
                <a href="{{ route('kasir.pesanan.edit', $pesanan->id_pesanan) }}"
                   class="mb-3 block w-full rounded-lg bg-stone-100 py-3 text-center font-semibold text-stone-800 hover:bg-stone-200">
                    Edit Pesanan
                </a>
            @endif

            @if($pesanan->status === 'Baru')

                <form action="{{ route('kasir.pesanan.ubah-status', $pesanan->id_pesanan) }}"
                      method="POST"
                      class="mb-3">
                    @csrf
                    @method('PATCH')

                    <button type="submit"
                            class="w-full bg-amber-900 hover:bg-amber-800 text-white py-3 rounded-lg font-semibold">
                        Proses Pesanan
                    </button>
                </form>

            @elseif($pesanan->status === 'Diproses')

                <form action="{{ route('kasir.pesanan.ubah-status', $pesanan->id_pesanan) }}"
                      method="POST">
                    @csrf
                    @method('PATCH')

                    <button type="submit"
                            class="w-full bg-green-700 hover:bg-green-800 text-white py-3 rounded-lg font-semibold">
                        Selesaikan Pesanan
                    </button>
                </form>

            @elseif($pesanan->status === 'Selesai')

                <div class="bg-green-50 text-green-700 p-4 rounded-lg text-sm text-center">
                    Pesanan sudah selesai diproses.
                </div>

            @elseif($pesanan->status === 'Dibatalkan')

                <div class="bg-red-50 text-red-700 p-4 rounded-lg text-sm text-center">
                    Pesanan ini telah dibatalkan.
                </div>

            @endif

            @if($pesanan->status === 'Baru')
                <form action="{{ route('kasir.pesanan.batalkan', $pesanan->id_pesanan) }}"
                      method="POST"
                      class="mt-3"
                      onsubmit="return confirm('Hapus pesanan ini dari pesanan aktif? Pesanan akan ditandai Dibatalkan, stok dikembalikan, dan riwayat/struk tetap tersimpan.')">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="w-full rounded-lg bg-red-100 py-3 font-semibold text-red-700 hover:bg-red-200">
                        Hapus Pesanan
                    </button>
                </form>
            @endif

        </div>

    </div>

</div>

{{-- Versi struk terpisah ditampilkan saat dicetak agar tampilan layar tidak ikut tercetak. --}}
<div id="printable-receipt">
    <div class="receipt">
        <header class="receipt-header">
            <h1>Kedai Kopi Senja</h1>
            <p>Struk Pembayaran</p>
        </header>

        <div class="receipt-meta">
            <div><span>No. Pesanan</span><strong>{{ $pesanan->kode_pesanan }}</strong></div>
            <div><span>Tanggal</span><strong>{{ $pesanan->created_at?->format('d-m-Y H:i') ?? '-' }}</strong></div>
            <div><span>Meja</span><strong>{{ $pesanan->no_meja }}</strong></div>
            <div><span>Pembayaran</span><strong>{{ $pesanan->metode_bayar }}</strong></div>
        </div>

        <table class="receipt-items">
            <thead>
                <tr>
                    <th>Menu</th>
                    <th>Jumlah</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pesanan->detailPesanans as $detail)
                    <tr>
                        <td>
                            {{ $detail->menu->nama_menu ?? 'Menu tidak ditemukan' }}@if($detail->ukuran) ({{ $detail->ukuran }})@endif
                            <small>Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }} / item</small>
                            @if((float) $detail->diskon_item > 0)
                                <small>Diskon Happy Hour: -Rp {{ number_format((float) $detail->diskon_item, 0, ',', '.') }}</small>
                            @endif
                        </td>
                        <td>{{ $detail->jumlah }}</td>
                        <td>Rp {{ number_format($detail->subtotal_item, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="receipt-totals">
            <div><span>Subtotal</span><span>Rp {{ number_format($pesanan->subtotal, 0, ',', '.') }}</span></div>
            @if((float) $pesanan->diskon > 0)
                <div><span>Diskon Happy Hour</span><span>-Rp {{ number_format((float) $pesanan->diskon, 0, ',', '.') }}</span></div>
                <div><span>Subtotal setelah diskon</span><span>Rp {{ number_format((float) $pesanan->subtotal - (float) $pesanan->diskon, 0, ',', '.') }}</span></div>
            @endif
            <div><span>Service</span><span>Rp {{ number_format($pesanan->service, 0, ',', '.') }}</span></div>
            <div><span>Pajak</span><span>Rp {{ number_format($pesanan->pajak, 0, ',', '.') }}</span></div>
            <div class="receipt-grand-total"><strong>Total</strong><strong>Rp {{ number_format($pesanan->total, 0, ',', '.') }}</strong></div>
        </div>

        <footer class="receipt-footer">
            Terima kasih telah berkunjung.
        </footer>
    </div>
</div>

<style>
    /* Sembunyikan struk di layar biasa; aturan print menampilkan hanya isi struk. */
    #printable-receipt {
        display: none;
    }

    @media print {
        @page {
            margin: 3mm;
        }

        html,
        body {
            margin: 0;
            min-height: 0;
            background: #fff;
        }

        body * {
            visibility: hidden !important;
        }

        #printable-receipt,
        #printable-receipt * {
            visibility: visible !important;
        }

        #printable-receipt {
            display: block !important;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            color: #111;
            background: #fff;
            font: 12px/1.45 Arial, sans-serif;
        }

        .receipt {
            width: 100%;
            max-width: 74mm;
            margin: 0 auto;
        }

        .receipt-header,
        .receipt-footer {
            text-align: center;
        }

        .receipt-header {
            border-bottom: 1px dashed #555;
            padding-bottom: 8px;
        }

        .receipt-header h1 {
            font-size: 18px;
            margin: 0;
        }

        .receipt-header p {
            margin: 2px 0 0;
        }

        .receipt-meta {
            border-bottom: 1px dashed #555;
            padding: 8px 0;
        }

        .receipt-meta div,
        .receipt-totals div {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }

        .receipt-header,
        .receipt-meta,
        .receipt-totals,
        .receipt-footer,
        .receipt-items tr {
            break-inside: avoid;
        }

        .receipt-items {
            border-collapse: collapse;
            width: 100%;
            margin: 8px 0;
        }

        .receipt-items th,
        .receipt-items td {
            padding: 4px 0;
            text-align: left;
            vertical-align: top;
        }

        .receipt-items th:last-child,
        .receipt-items td:last-child {
            text-align: right;
        }

        .receipt-items small {
            display: block;
        }

        .receipt-totals {
            border-top: 1px dashed #555;
            padding-top: 8px;
        }

        .receipt-grand-total {
            border-top: 1px solid #111;
            font-size: 14px;
            margin-top: 4px;
            padding-top: 4px;
        }

        .receipt-footer {
            border-top: 1px dashed #555;
            margin-top: 8px;
            padding-top: 8px;
        }
    }
</style>

@endsection
