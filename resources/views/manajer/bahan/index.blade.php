@extends('layouts.staf')

@section('title', 'Kelola Bahan')

@section('content')
    {{-- Halaman ini menggabungkan peringatan stok, form tambah, pencarian, dan pengelolaan bahan. --}}
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Kelola Bahan</h2>
        <p class="mt-1 text-stone-500">Daftar bahan baku dan stok kedai.</p>
    </div>

    {{-- Bahan ditandai menipis jika jumlahnya kurang dari batas minimum yang disimpan. --}}
    @if($bahanMenipis->isNotEmpty())
        <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-5 text-amber-950">
            <h3 class="font-bold">Peringatan: {{ $bahanMenipis->count() }} bahan menipis atau habis</h3>
            <p class="mt-1 text-sm">
                {{ $bahanMenipis->map(fn ($bahan) => $bahan->nama_bahan . ' (' . number_format((float) $bahan->stok, 2, ',', '.') . ' ' . $bahan->satuan_dasar . ')')->implode(', ') }}
            </p>
        </div>
    @endif

    {{-- Form tambah tidak mengisi stok awal; penambahan stok dicatat lewat menu stok masuk. --}}
    <div class="mb-6 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <h3 class="mb-4 text-lg font-bold text-stone-800">Tambah Bahan</h3>

        <form action="{{ route('manajer.bahan.store') }}" method="POST"
              class="grid grid-cols-1 gap-4 md:grid-cols-4">
            @csrf

            <label class="text-sm font-medium text-stone-700">
                Nama bahan
                <input type="text" name="nama_bahan" value="{{ old('nama_bahan') }}"
                       maxlength="100" required
                       class="mt-2 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>

            <label class="text-sm font-medium text-stone-700">
                Satuan dasar
                <select name="satuan_dasar" required
                        class="mt-2 w-full rounded-lg border border-stone-300 px-3 py-2">
                    <option value="">Pilih satuan</option>
                    @foreach(['g', 'ml', 'pcs'] as $satuan)
                        <option value="{{ $satuan }}" @selected(old('satuan_dasar') === $satuan)>
                            {{ $satuan }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="text-sm font-medium text-stone-700">
                Batas minimum
                <input type="number" name="batas_minimum" value="{{ old('batas_minimum', 50) }}"
                       min="0" step="0.01" required
                       class="mt-2 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>

            <div class="flex items-end">
                <button type="submit"
                        class="w-full rounded-lg bg-amber-900 px-4 py-2 font-semibold text-white hover:bg-amber-800">
                    Tambah Bahan
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel mendukung pencarian, pengubahan inline, dan penghapusan yang divalidasi controller. --}}
    <div class="rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-stone-200 p-5 sm:flex-row sm:items-center sm:justify-between">
            <h3 class="text-lg font-bold text-stone-800">Daftar Bahan ({{ $bahans->count() }})</h3>

            <form action="{{ route('manajer.bahan.index') }}" method="GET" class="flex gap-2">
                <input type="search" id="live-search" data-live-search name="cari" value="{{ request('cari') }}"
                       placeholder="Cari nama bahan"
                       class="rounded-lg border border-stone-300 px-3 py-2">
                <button type="submit"
                        class="rounded-lg bg-stone-800 px-4 py-2 text-sm font-semibold text-white">
                    Cari
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-600">
                    <tr>
                        <th class="p-4">Nama Bahan</th>
                        <th class="p-4">Stok</th>
                        <th class="p-4">Satuan</th>
                        <th class="p-4">Batas Minimum</th>
                        <th class="p-4">Harga per Satuan</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($bahans as $bahan)
                        <tr>
                            <td class="p-4 font-medium text-stone-800">
                                {{ $bahan->nama_bahan }}
                                @if((float) $bahan->stok < (float) $bahan->batas_minimum)
                                    <span class="ml-2 rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-900">
                                        Menipis
                                    </span>
                                @endif
                            </td>
                            <td class="p-4">{{ number_format((float) $bahan->stok, 2, ',', '.') }}</td>
                            <td class="p-4">{{ $bahan->satuan_dasar }}</td>
                            <td class="p-4">{{ number_format((float) $bahan->batas_minimum, 2, ',', '.') }}</td>
                            <td class="p-4">Rp {{ number_format((float) $bahan->harga_per_satuan, 0, ',', '.') }}</td>
                            <td class="p-4">
                                <div class="grid gap-3">
                                    <details>
                                        <summary class="cursor-pointer font-semibold text-amber-900">Ubah</summary>
                                        <form action="{{ route('manajer.bahan.update', $bahan->id_bahan) }}" method="POST"
                                              class="mt-3 grid min-w-64 gap-2">
                                            @csrf
                                            @method('PUT')
                                            <input name="nama_bahan" value="{{ $bahan->nama_bahan }}" required maxlength="100"
                                                   class="rounded border border-stone-300 px-2 py-1">
                                            <select name="satuan_dasar" required class="rounded border border-stone-300 px-2 py-1">
                                                @foreach(['g', 'ml', 'pcs'] as $satuan)
                                                    <option value="{{ $satuan }}" @selected($bahan->satuan_dasar === $satuan)>{{ $satuan }}</option>
                                                @endforeach
                                            </select>
                                            <label class="text-xs text-stone-600">Stok saat ini ({{ $bahan->satuan_dasar }})
                                                <input type="number" name="stok" value="{{ $bahan->stok }}"
                                                       min="0" step="0.01" required
                                                       class="mt-1 w-full rounded border border-stone-300 px-2 py-1">
                                            </label>
                                            <label class="text-xs text-stone-600">Batas minimum ({{ $bahan->satuan_dasar }})
                                                <input type="number" name="batas_minimum" value="{{ $bahan->batas_minimum }}"
                                                       min="0" step="0.01" required
                                                       class="mt-1 w-full rounded border border-stone-300 px-2 py-1">
                                            </label>
                                            <button class="rounded bg-amber-900 px-3 py-2 text-white">Simpan</button>
                                        </form>
                                    </details>
                                    <form action="{{ route('manajer.bahan.destroy', $bahan->id_bahan) }}" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus bahan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-red-700 hover:text-red-900">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-stone-500">
                                Belum ada bahan yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p class="mt-3 text-sm text-stone-500">
        Bahan hanya dapat dihapus jika stoknya kosong dan belum digunakan dalam resep atau riwayat stok.
    </p>
@endsection
