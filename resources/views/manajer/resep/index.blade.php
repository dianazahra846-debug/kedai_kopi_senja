@extends('layouts.staf')

@section('title', 'Kelola Resep')

@section('content')
    {{-- Pilih menu terlebih dahulu, lalu kelola bahan dan takaran resepnya. --}}
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Kelola Resep</h2>
        <p class="mt-1 text-stone-500">Setiap menu harus memiliki setidaknya satu bahan resep agar dapat dipesan.</p>
    </div>

    <section class="mb-6 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <form action="{{ route('manajer.resep.index') }}" method="GET" class="mb-5 flex flex-wrap items-end gap-3">
            <label class="text-sm font-medium">Pilih menu
                <select name="id_menu" onchange="this.form.submit()" class="mt-1 block rounded-lg border border-stone-300 px-3 py-2">
                    @foreach($menus as $menu)
                        <option value="{{ $menu->id_menu }}" @selected((int) request('id_menu', $selectedMenu?->id_menu) === (int) $menu->id_menu)>
                            {{ $menu->nama_menu }}
                        </option>
                    @endforeach
                </select>
            </label>
        </form>

        {{-- Form bahan hanya tersedia bila menu yang dipilih benar-benar ada. --}}
        @if($selectedMenu)
            <h3 class="mb-4 text-lg font-bold">Tambah bahan untuk {{ $selectedMenu->nama_menu }}</h3>
            <form action="{{ route('manajer.resep.store') }}" method="POST" class="grid gap-4 md:grid-cols-4">
                @csrf
                <input type="hidden" name="id_menu" value="{{ $selectedMenu->id_menu }}">
                <label class="text-sm font-medium">Bahan
                    <select name="id_bahan" required class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
                        @foreach($bahans as $bahan)
                            <option value="{{ $bahan->id_bahan }}">
                                {{ $bahan->nama_bahan }} - {{ number_format((float) $bahan->stok, 2, ',', '.') }} {{ $bahan->satuan_dasar }} tersedia
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-medium">Takaran per porsi
                    <input type="number" name="takaran" min="0.01" step="0.01" required
                           class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
                </label>
                <p class="self-end pb-2 text-sm text-stone-500">Satuan mengikuti satuan dasar bahan.</p>
                <button class="self-end rounded-lg bg-amber-900 px-4 py-2 font-semibold text-white">Tambah ke Resep</button>
            </form>
        @else
            <p class="text-stone-500">Belum ada menu untuk diatur resepnya.</p>
        @endif
    </section>

    {{-- Tabel ini menampilkan stok bahan dan form untuk mengubah atau melepas bahan dari resep. --}}
    @if($selectedMenu)
        <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
            <h3 class="border-b border-stone-200 p-5 text-lg font-bold">Resep {{ $selectedMenu->nama_menu }}</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-50 text-stone-600">
                        <tr>
                            <th class="p-4">Bahan</th>
                            <th class="p-4">Takaran per porsi</th>
                            <th class="p-4">Stok tersedia</th>
                            <th class="p-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($selectedMenu->reseps as $resep)
                            <tr>
                                <td class="p-4">{{ $resep->bahan?->nama_bahan ?? 'Bahan tidak ditemukan' }}</td>
                                <td class="p-4">
                                    <form action="{{ route('manajer.resep.update', $resep->id_resep) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="number" name="takaran" value="{{ $resep->takaran }}" min="0.01" step="0.01" required
                                               class="w-28 rounded border border-stone-300 px-2 py-1">
                                        <span>{{ $resep->bahan?->satuan_dasar }}</span>
                                        <button class="rounded bg-stone-800 px-3 py-1 text-white">Simpan</button>
                                    </form>
                                </td>
                                <td class="p-4">
                                    @if($resep->bahan)
                                        <span>
                                            {{ number_format((float) $resep->bahan->stok, 2, ',', '.') }}
                                            {{ $resep->bahan->satuan_dasar }}
                                        </span>
                                        @if((float) $resep->bahan->stok < (float) $resep->takaran)
                                            <span class="mt-1 block text-xs font-semibold text-red-700">
                                                Stok belum cukup untuk 1 porsi
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-stone-500">Bahan tidak tersedia</span>
                                    @endif
                                </td>
                                <td class="p-4">
                                    <form action="{{ route('manajer.resep.destroy', $resep->id_resep) }}" method="POST"
                                          onsubmit="return confirm('Hapus bahan ini dari resep?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="font-semibold text-red-700">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-8 text-center text-stone-500">Menu ini belum memiliki resep dan tidak dapat dipesan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
