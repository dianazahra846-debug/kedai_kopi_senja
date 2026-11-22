@extends('layouts.staf')

@section('title', 'Daftar Bahan Menipis')

@section('content')
    {{-- Laporan membandingkan stok dengan batas minimum dan menampilkan selisih kebutuhan. --}}
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Daftar Bahan Menipis</h2>
        <p class="mt-1 text-stone-500">{{ $bahanMenipis->count() }} dari {{ $totalBahan }} bahan berada di bawah batas minimum.</p>
    </div>
    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-600"><tr><th class="p-4">Bahan</th><th class="p-4">Stok saat ini</th><th class="p-4">Batas minimum</th><th class="p-4">Kekurangan</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    {{-- Nilai kekurangan dibatasi minimal nol agar tidak menampilkan angka negatif. --}}
                    @forelse($bahanMenipis as $bahan)
                        <tr>
                            <td class="p-4 font-semibold">{{ $bahan->nama_bahan }}</td>
                            <td class="p-4">{{ number_format((float) $bahan->stok, 2, ',', '.') }} {{ $bahan->satuan_dasar }}</td>
                            <td class="p-4">{{ number_format((float) $bahan->batas_minimum, 2, ',', '.') }} {{ $bahan->satuan_dasar }}</td>
                            <td class="p-4">{{ number_format(max(0, (float) $bahan->batas_minimum - (float) $bahan->stok), 2, ',', '.') }} {{ $bahan->satuan_dasar }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-8 text-center text-stone-500">Tidak ada bahan yang menipis.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
