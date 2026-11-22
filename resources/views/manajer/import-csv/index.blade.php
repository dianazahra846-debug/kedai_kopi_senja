@extends('layouts.staf')

@section('title', 'Import CSV')

@section('content')
    {{-- Form multipart mengirim file dan jenis katalog ke controller, lalu service memvalidasi setiap baris. --}}
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Import CSV Menu & Bahan</h2>
        <p class="mt-1 text-stone-500">Tambahkan atau perbarui katalog dari file CSV. Data hanya disimpan jika seluruh baris valid.</p>
    </div>

    <section class="mb-6 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <h3 class="mb-4 text-lg font-bold text-stone-800">Unggah CSV</h3>
        <form action="{{ route('manajer.import-csv.store') }}" method="POST" enctype="multipart/form-data"
              class="grid gap-4 md:grid-cols-3">
            @csrf
            <label class="text-sm font-medium text-stone-700">
                Jenis data
                <select name="jenis" required class="mt-2 w-full rounded-lg border border-stone-300 px-3 py-2">
                    <option value="">Pilih jenis CSV</option>
                    <option value="menu" @selected(old('jenis') === 'menu')>Menu</option>
                    <option value="bahan" @selected(old('jenis') === 'bahan')>Bahan</option>
                </select>
            </label>

            <label class="text-sm font-medium text-stone-700 md:col-span-2">
                File CSV (maksimal 5 MB)
                <input type="file" name="file" accept=".csv,text/csv" required
                       class="mt-2 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>

            <button type="submit"
                    class="rounded-lg bg-amber-900 px-4 py-2 font-semibold text-white hover:bg-amber-800 md:col-span-3">
                Import Data
            </button>
        </form>
    </section>

    {{-- Contoh header menunjukkan kolom wajib untuk impor menu dan bahan. --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
            <h3 class="mb-2 text-lg font-bold text-stone-800">Format CSV Menu</h3>
            <p class="mb-3 text-sm text-stone-600">Header wajib dan urutan kolom boleh berbeda:</p>
            <pre class="overflow-x-auto rounded-lg bg-stone-100 p-3 text-sm">kode,nama_menu,kategori,harga_jual
MNU-015,Es Kopi Senja,Minuman,25000</pre>
            <p class="mt-3 text-sm text-stone-600">
                Kategori yang belum ada di master kategori tetap diimpor sebagai teks. Menu baru otomatis aktif, tetapi tetap perlu resep sebelum dapat dipesan.
                Data dengan kode atau nama yang sudah ada akan diperbarui.
            </p>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
            <h3 class="mb-2 text-lg font-bold text-stone-800">Format CSV Bahan</h3>
            <p class="mb-3 text-sm text-stone-600">Header wajib dan urutan kolom boleh berbeda:</p>
            <pre class="overflow-x-auto rounded-lg bg-stone-100 p-3 text-sm">kode,nama_bahan,stok_awal,satuan,harga_per_satuan
BHN-021,Bubuk vanila,1,kg,120000</pre>
            <p class="mt-3 text-sm text-stone-600">
                Satuan kg/liter dikonversi ke g/ml; satuan dasar g, ml, dan pcs juga didukung.
                Stok awal hanya dipakai untuk bahan baru. Impor ulang tidak menimpa stok berjalan.
            </p>
        </section>
    </div>

    <p class="mt-5 text-sm text-stone-500">
        Jika satu baris tidak valid, seluruh file dibatalkan dan pesan akan menunjukkan baris yang perlu diperbaiki.
    </p>
@endsection
