
@extends('layouts.staf')

@section('title', 'Daftar Menu')

@section('content')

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

{{-- Daftar Menu --}}
<div class="bg-white border border-stone-200 rounded-xl shadow-sm overflow-hidden">

    <div class="p-5 border-b border-stone-200 flex flex-col md:flex-row md:justify-between md:items-center gap-3">

        <div>
            <h3 class="text-lg font-bold text-stone-800">
                Semua Menu
            </h3>

            <p class="text-sm text-stone-500 mt-1">
                Informasi menu Kedai Kopi Senja.
            </p>
        </div>

        <a href="{{ route('kasir.pesanan.create') }}"
           class="bg-amber-900 hover:bg-amber-800 text-white px-5 py-3 rounded-lg font-semibold text-center">
            + Buat Pesanan
        </a>

    </div>

    <div class="overflow-x-auto">

        <table class="w-full text-sm text-left">

            <thead class="bg-stone-50 text-stone-600">
                <tr>
                    <th class="px-5 py-4">No.</th>
                    <th class="px-5 py-4">Nama Menu</th>
                    <th class="px-5 py-4">Kategori</th>
                    <th class="px-5 py-4">Harga Jual</th>
                    <th class="px-5 py-4">Ketersediaan</th>
                    <th class="px-5 py-4">Status</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-stone-100">

                @forelse($menus as $index => $menu)

                    @php
                        $ketersediaan = $menu->cekKetersediaan();

                        $warnaKetersediaan = [
                            'Tersedia' => 'bg-green-100 text-green-700',
                            'Habis' => 'bg-red-100 text-red-700',
                            'Belum ada resep' => 'bg-yellow-100 text-yellow-700',
                            'Nonaktif' => 'bg-stone-100 text-stone-600',
                        ];
                    @endphp

                    <tr class="hover:bg-amber-50/50">

                        <td class="px-5 py-4 text-stone-500">
                            {{ $index + 1 }}
                        </td>

                        <td class="px-5 py-4 font-semibold text-stone-800">
                            {{ $menu->nama_menu }}
                        </td>

                        <td class="px-5 py-4">
                            {{ $menu->kategori }}
                        </td>

                        <td class="px-5 py-4 font-semibold">
                            Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}
                        </td>

                        <td class="px-5 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $warnaKetersediaan[$ketersediaan['status_label']] ?? 'bg-stone-100 text-stone-600' }}">
                                {{ $ketersediaan['status_label'] }}
                            </span>
                        </td>

                        <td class="px-5 py-4">
                            @if($menu->is_aktif)
                                <span class="text-green-700 font-semibold">
                                    Aktif
                                </span>
                            @else
                                <span class="text-red-600 font-semibold">
                                    Nonaktif
                                </span>
                            @endif
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-stone-400">
                            Belum ada data menu.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

@endsection
