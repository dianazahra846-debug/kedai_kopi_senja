
@extends('layouts.staf')

@section('title', 'Daftar Menu')

@section('content')

{{-- Ringkasan katalog membantu Kasir melihat jumlah menu aktif dan nonaktif dengan cepat. --}}
<div class="mb-8">
    <h2 class="text-2xl font-bold text-stone-800">
        Daftar Menu
    </h2>

    <p class="text-stone-500 mt-1">
        Lihat daftar menu, harga, dan ketersediaan bahan.
    </p>
</div>

{{-- Ringkasan Menu --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-7">

    <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-sm">
        <p class="text-sm text-stone-500">Total Menu</p>
        <h3 class="text-3xl font-bold text-amber-950 mt-2">
            {{ $menus->count() }}
        </h3>
    </div>

    <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-sm">
        <p class="text-sm text-stone-500">Menu Aktif</p>
        <h3 class="text-3xl font-bold text-green-700 mt-2">
            {{ $menus->where('is_aktif', true)->count() }}
        </h3>
    </div>

    <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-sm">
        <p class="text-sm text-stone-500">Menu Nonaktif</p>
        <h3 class="text-3xl font-bold text-red-600 mt-2">
            {{ $menus->where('is_aktif', false)->count() }}
        </h3>
    </div>

</div>

{{-- Daftar menu dapat dicari dan memperlihatkan ketersediaan berdasarkan resep serta stok bahan. --}}
<section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
    <div class="flex flex-col gap-4 border-b border-stone-200 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-lg font-bold text-stone-800">Semua Menu</h3>
            <p class="mt-1 text-sm text-stone-500">Informasi menu Kedai Kopi Senja.</p>
        </div>
        <a href="{{ route('kasir.pesanan.create') }}"
           class="rounded-lg bg-amber-900 px-5 py-3 text-center font-semibold text-white">
            + Buat Pesanan
        </a>
    </div>

    <form action="{{ route('kasir.menu.index') }}" method="GET" class="flex gap-2 border-b border-stone-200 p-5">
        <input type="search" id="live-search" data-live-search name="cari" value="{{ request('cari') }}"
               placeholder="Cari nama menu"
               class="w-full max-w-sm rounded-lg border border-stone-300 px-3 py-2">
        <button class="rounded-lg bg-amber-900 px-4 py-2 font-semibold text-white">Cari</button>
    </form>

    <div class="grid gap-5 p-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($menus as $menu)
            @php($ketersediaan = $menu->cekKetersediaan())
            @php($warnaKetersediaan = [
                'Tersedia' => 'bg-green-100 text-green-700',
                'Habis' => 'bg-red-100 text-red-700',
                'Belum ada resep' => 'bg-yellow-100 text-yellow-700',
                'Nonaktif' => 'bg-stone-100 text-stone-600',
            ])
            <article class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-xl font-bold text-amber-950">
                        {{ mb_substr($menu->nama_menu, 0, 1) }}
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $warnaKetersediaan[$ketersediaan['status_label']] ?? 'bg-stone-100 text-stone-600' }}">
                        {{ $ketersediaan['status_label'] }}
                    </span>
                </div>
                <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-stone-500">{{ $menu->kategori }}</p>
                <h3 class="mt-1 text-lg font-bold text-stone-800">{{ $menu->nama_menu }}</h3>
                <p class="mt-2 text-xl font-bold text-amber-950">Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}</p>
                <div class="mt-5 border-t border-stone-200 pt-4">
                    <span class="text-sm font-semibold {{ $menu->is_aktif ? 'text-green-700' : 'text-red-700' }}">
                        {{ $menu->is_aktif ? 'Menu aktif' : 'Menu nonaktif' }}
                    </span>
                </div>
            </article>
        @empty
            <p class="col-span-full p-8 text-center text-stone-500">Belum ada menu yang cocok.</p>
        @endforelse
    </div>
</section>

@endsection
