@extends('layouts.staf')

@section('title', 'Laporan Penjualan')

@section('content')
    {{-- Pengguna memilih periode; controller mengelompokkan jumlah dan pendapatan per menu. --}}
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Laporan Penjualan</h2>
        <p class="mt-1 text-stone-500">Pendapatan per menu dihitung dari harga transaksi setelah diskon.</p>
    </div>
    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl bg-white p-5 shadow-sm">
        <label class="text-sm font-medium">Dari
            <input type="date" name="dari" value="{{ $dari }}" required class="mt-1 block rounded border border-stone-300 px-3 py-2">
        </label>
        <label class="text-sm font-medium">Sampai
            <input type="date" name="sampai" value="{{ $sampai }}" required class="mt-1 block rounded border border-stone-300 px-3 py-2">
        </label>
        <button class="rounded bg-amber-900 px-4 py-2 font-semibold text-white">Tampilkan</button>
    </form>
    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-600"><tr><th class="p-4">Menu</th><th class="p-4">Kategori</th><th class="p-4">Porsi terjual</th><th class="p-4">Pendapatan</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    {{-- Data sudah mengecualikan pesanan batal dan mengurangi diskon item. --}}
                    @forelse($laporans as $laporan)
                        <tr><td class="p-4 font-semibold">{{ $laporan->nama_menu }}</td><td class="p-4">{{ $laporan->kategori }}</td><td class="p-4">{{ $laporan->total_terjual }}</td><td class="p-4">Rp {{ number_format((float) $laporan->total_pendapatan, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="p-8 text-center text-stone-500">Tidak ada penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
