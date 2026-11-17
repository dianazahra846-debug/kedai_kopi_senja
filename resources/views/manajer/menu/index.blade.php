@extends('layouts.staf')

@section('title', 'Kelola Menu')

@section('content')
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Kelola Menu</h2>
        <p class="mt-1 text-stone-500">Atur harga jual, kategori, dan status ketersediaan menu.</p>
    </div>

    <section class="mb-6 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <h3 class="mb-4 text-lg font-bold">Tambah Menu</h3>
        <form action="{{ route('manajer.menu.store') }}" method="POST" class="grid gap-4 md:grid-cols-5">
            @csrf
            <input name="nama_menu" value="{{ old('nama_menu') }}" maxlength="100" required placeholder="Nama menu"
                   class="rounded-lg border border-stone-300 px-3 py-2">
            <input name="kategori" value="{{ old('kategori') }}" maxlength="50" required placeholder="Kategori"
                   class="rounded-lg border border-stone-300 px-3 py-2">
            <input type="number" name="harga_jual" value="{{ old('harga_jual') }}" min="0" step="0.01" required
                   placeholder="Harga jual" class="rounded-lg border border-stone-300 px-3 py-2">
            <select name="is_aktif" class="rounded-lg border border-stone-300 px-3 py-2">
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
            <button class="rounded-lg bg-amber-900 px-4 py-2 font-semibold text-white">Tambah Menu</button>
        </form>
    </section>

    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="border-b border-stone-200 p-5">
            <form action="{{ route('manajer.menu.index') }}" method="GET" class="flex gap-2">
                <input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari menu"
                       class="rounded-lg border border-stone-300 px-3 py-2">
                <button class="rounded-lg bg-stone-800 px-4 py-2 text-white">Cari</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-600">
                    <tr>
                        <th class="p-4">Menu</th><th class="p-4">Kategori</th><th class="p-4">Harga</th>
                        <th class="p-4">Resep</th><th class="p-4">Ketersediaan</th><th class="p-4">Status</th><th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($menus as $menu)
                        @php($ketersediaan = $menu->cekKetersediaan())
                        <tr>
                            <td class="p-4 font-semibold">{{ $menu->nama_menu }}</td>
                            <td class="p-4">{{ $menu->kategori }}</td>
                            <td class="p-4">Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}</td>
                            <td class="p-4">{{ $menu->reseps_count }} bahan</td>
                            <td class="p-4">{{ $ketersediaan['status_label'] }}</td>
                            <td class="p-4">{{ $menu->is_aktif ? 'Aktif' : 'Nonaktif' }}</td>
                            <td class="p-4">
                                <details>
                                    <summary class="cursor-pointer font-semibold text-amber-900">Ubah</summary>
                                    <div class="mt-3 min-w-64 space-y-3">
                                        <form action="{{ route('manajer.menu.update', $menu->id_menu) }}" method="POST" class="grid gap-2">
                                            @csrf
                                            @method('PUT')
                                            <input name="nama_menu" value="{{ $menu->nama_menu }}" maxlength="100" required
                                                   class="rounded border border-stone-300 px-2 py-1">
                                            <input name="kategori" value="{{ $menu->kategori }}" maxlength="50" required
                                                   class="rounded border border-stone-300 px-2 py-1">
                                            <input type="number" name="harga_jual" value="{{ $menu->harga_jual }}"
                                                   min="0" step="0.01" required class="rounded border border-stone-300 px-2 py-1">
                                            <select name="is_aktif" class="rounded border border-stone-300 px-2 py-1">
                                                <option value="1" @selected($menu->is_aktif)>Aktif</option>
                                                <option value="0" @selected(!$menu->is_aktif)>Nonaktif</option>
                                            </select>
                                            <button class="rounded bg-amber-900 px-3 py-2 text-white">Simpan Perubahan</button>
                                        </form>
                                        <form action="{{ route('manajer.menu.toggle', $menu->id_menu) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button class="w-full rounded border border-stone-300 px-3 py-2">
                                                {{ $menu->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }} Menu
                                            </button>
                                        </form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-8 text-center text-stone-500">Belum ada menu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
