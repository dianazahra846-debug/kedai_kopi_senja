@extends('layouts.staf')

@section('title', 'Laporan Margin')

@section('content')
    {{-- HPP dan margin dihitung dari resep serta harga bahan terakhir yang disimpan. --}}
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Margin per Menu</h2>
        <p class="mt-1 text-stone-500">HPP memakai harga bahan terakhir yang tersimpan; harga menu mengikuti harga jual saat ini.</p>
        <p class="mt-1 text-xs text-stone-500">
            Pembaruan harga bahan terakhir: {{ $terakhirUpdate ? \Carbon\Carbon::parse($terakhirUpdate)->format('d/m/Y H:i') : 'belum pernah diperbarui' }}.
        </p>
    </div>
    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-600"><tr><th class="p-4">Menu</th><th class="p-4">Harga jual</th><th class="p-4">HPP</th><th class="p-4">Margin kotor</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    {{-- Perhitungan tiap baris memakai helper model Menu, bukan nilai yang dikirim browser. --}}
                    @forelse($menus as $menu)
                        <tr>
                            <td class="p-4 font-semibold">{{ $menu->nama_menu }}</td>
                            <td class="p-4">Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}</td>
                            <td class="p-4">Rp {{ number_format($menu->hitungHPP(), 0, ',', '.') }}</td>
                            <td class="p-4">Rp {{ number_format($menu->hitungMargin(), 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-8 text-center text-stone-500">Belum ada menu dengan resep lengkap.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
