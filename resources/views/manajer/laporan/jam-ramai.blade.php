@extends('layouts.staf')

@section('title', 'Laporan Jam Ramai')

@section('content')
    {{-- Pengguna memilih periode untuk melihat distribusi pesanan pada setiap jam. --}}
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Laporan Jam Ramai</h2>
        <p class="mt-1 text-stone-500">Jumlah pesanan per jam, tidak termasuk pesanan yang dibatalkan.</p>
    </div>

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl bg-white p-5 shadow-sm">
        <label class="text-sm font-medium">Dari
            <input type="date" name="dari" value="{{ $dari }}" required
                   class="mt-1 block rounded border border-stone-300 px-3 py-2">
        </label>
        <label class="text-sm font-medium">Sampai
            <input type="date" name="sampai" value="{{ $sampai }}" required
                   class="mt-1 block rounded border border-stone-300 px-3 py-2">
        </label>
        <button class="rounded bg-amber-900 px-4 py-2 font-semibold text-white">Tampilkan</button>
    </form>

    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-600">
                    <tr><th class="p-4">Jam</th><th class="p-4">Jumlah pesanan</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($laporans as $laporan)
                        <tr>
                            <td class="p-4 font-semibold">
                                {{ sprintf('%02d.00 - %02d.59', $laporan->jam, $laporan->jam) }}
                            </td>
                            <td class="p-4">{{ $laporan->jumlah_pesanan }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
