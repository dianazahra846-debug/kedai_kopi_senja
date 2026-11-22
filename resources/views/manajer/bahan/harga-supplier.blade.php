@extends('layouts.staf')

@section('title', 'Harga Bahan Supplier')

@section('content')
    {{-- Halaman menampilkan harga tersimpan dan meminta controller menyinkronkan data dari API supplier. --}}
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Harga Bahan Supplier</h2>
        <p class="mt-1 text-stone-500">Jika supplier tidak tersedia, sistem tetap memakai harga terakhir yang tersimpan.</p>
        <p class="mt-1 text-xs text-stone-500">
            Pembaruan terakhir: {{ $terakhirUpdate ? \Carbon\Carbon::parse($terakhirUpdate)->format('d/m/Y H:i') : 'belum pernah diperbarui' }}.
        </p>
    </div>
    <form action="{{ route('manajer.harga-bahan.sinkron') }}" method="POST" class="mb-6">
        @csrf
        <button class="rounded-lg bg-amber-900 px-5 py-3 font-semibold text-white">Perbarui Harga dari Supplier</button>
    </form>
    {{-- Harga lokal tetap ditampilkan termasuk waktu update terakhir jika API sedang tidak tersedia. --}}
    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-600"><tr><th class="p-4">Bahan</th><th class="p-4">Harga per satuan dasar</th><th class="p-4">Terakhir diperbarui</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($bahans as $bahan)
                        <tr>
                            <td class="p-4 font-semibold">{{ $bahan->nama_bahan }}</td>
                            <td class="p-4">Rp {{ number_format((float) $bahan->harga_per_satuan, 2, ',', '.') }} / {{ $bahan->satuan_dasar }}</td>
                            <td class="p-4">{{ $bahan->harga_diperbarui_pada?->format('d/m/Y H:i') ?? 'Belum tersedia' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
