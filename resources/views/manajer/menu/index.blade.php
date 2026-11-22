@extends('layouts.staf')

@section('title', 'Kelola Menu')

@section('content')
    {{-- Kelola katalog menu, status aktif, dan navigasi ke resep dari satu halaman. --}}
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Kelola Menu</h2>
        <p class="mt-1 text-stone-500">Atur harga jual, kategori, dan status ketersediaan menu.</p>
    </div>

    {{-- Menu baru diarahkan ke pengaturan resep setelah data dasar berhasil disimpan. --}}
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
                <input type="search" id="live-search" data-live-search name="cari" value="{{ request('cari') }}" placeholder="Cari menu"
                       class="w-full max-w-sm rounded-lg border border-stone-300 px-3 py-2">
                <button class="rounded-lg bg-amber-900 px-4 py-2 font-semibold text-white">Cari</button>
            </form>
        </div>
        {{-- Kartu menampilkan status kesiapan stok dan menyediakan form ubah/nonaktifkan menu. --}}
        <div class="grid gap-5 p-5 sm:grid-cols-2 xl:grid-cols-3">
            @forelse($menus as $menu)
                @php($ketersediaan = $menu->cekKetersediaan())
                <article class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-xl font-bold text-amber-950">
                            {{ mb_substr($menu->nama_menu, 0, 1) }}
                        </div>
                        <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-stone-700">
                            {{ $ketersediaan['status_label'] }}
                        </span>
                    </div>
                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-stone-500">{{ $menu->kategori }}</p>
                    <a href="{{ route('manajer.resep.index', ['id_menu' => $menu->id_menu]) }}"
                       class="mt-1 inline-block text-lg font-bold text-stone-800 hover:text-amber-900">
                        {{ $menu->nama_menu }}
                    </a>
                    <p class="mt-1 text-xs font-medium text-amber-900">Klik nama menu untuk melihat resep</p>
                    <p class="mt-2 text-xl font-bold text-amber-950">Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}</p>
                    <div class="mt-3 flex items-center justify-between text-sm text-stone-500">
                        <span>{{ $menu->reseps_count }} bahan resep</span>
                        <span class="font-semibold {{ $menu->is_aktif ? 'text-green-700' : 'text-red-700' }}">
                            {{ $menu->is_aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <details class="mt-5 border-t border-stone-200 pt-4">
                        <summary class="cursor-pointer font-semibold text-amber-900">Ubah menu</summary>
                        <div class="mt-3 space-y-3">
                            <form action="{{ route('manajer.menu.update', $menu->id_menu) }}" method="POST" class="grid gap-2">
                                @csrf
                                @method('PUT')
                                <input name="nama_menu" value="{{ $menu->nama_menu }}" maxlength="100" required
                                       class="rounded-lg border border-stone-300 px-3 py-2">
                                <input name="kategori" value="{{ $menu->kategori }}" maxlength="50" required
                                       class="rounded-lg border border-stone-300 px-3 py-2">
                                <input type="number" name="harga_jual" value="{{ $menu->harga_jual }}"
                                       min="0" step="0.01" required class="rounded-lg border border-stone-300 px-3 py-2">
                                <select name="is_aktif" class="rounded-lg border border-stone-300 px-3 py-2">
                                    <option value="1" @selected($menu->is_aktif)>Aktif</option>
                                    <option value="0" @selected(!$menu->is_aktif)>Nonaktif</option>
                                </select>
                                <button class="rounded-lg bg-amber-900 px-3 py-2 font-semibold text-white">Simpan Perubahan</button>
                            </form>
                            <form action="{{ route('manajer.menu.toggle', $menu->id_menu) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button class="w-full rounded-lg border border-stone-300 px-3 py-2 font-semibold">
                                    {{ $menu->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }} Menu
                                </button>
                            </form>
                        </div>
                    </details>
                </article>
            @empty
                <p class="col-span-full p-8 text-center text-stone-500">Belum ada menu yang cocok.</p>
            @endforelse
        </div>
    </section>
@endsection
