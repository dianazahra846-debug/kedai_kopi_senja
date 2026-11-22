@extends('layouts.staf')

@section('title', 'Stok Masuk dan Pembelian')

@section('content')
    {{-- Halaman ini memisahkan pembelian, penyesuaian manual, dan dua jenis riwayat stok. --}}
    <div class="mb-7">
        <h2 class="text-2xl font-bold text-stone-800">Stok Masuk & Pembelian Bahan</h2>
        <p class="mt-1 text-stone-500">Catat pembelian, jumlah yang diterima, biaya, dan keterangan. Stok bertambah otomatis.</p>
    </div>

    {{-- Pembelian menambah stok dan sekaligus menyimpan harga serta total pengeluaran. --}}
    <section class="mb-6 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <h3 class="mb-4 text-lg font-bold">Catat Pembelian</h3>
        <form action="{{ route('manajer.stok-masuk.store') }}" method="POST" class="grid gap-4 md:grid-cols-3">
            @csrf
            <label class="text-sm font-medium">Tanggal
                <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required
                       class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>
            <label class="text-sm font-medium">Bahan
                <select name="id_bahan" required class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
                    @foreach($bahans as $bahan)
                        <option value="{{ $bahan->id_bahan }}" @selected((string) old('id_bahan') === (string) $bahan->id_bahan)>
                            {{ $bahan->nama_bahan }} ({{ $bahan->satuan_dasar }})
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium">Jumlah dibeli (satuan dasar)
                <input type="number" name="jumlah" value="{{ old('jumlah') }}" min="0.01" step="0.01" required
                       class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>
            <label class="text-sm font-medium">Harga beli per satuan (Rp)
                <input type="number" name="harga_satuan_beli" value="{{ old('harga_satuan_beli') }}" min="0" step="0.01" required
                       class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>
            <label class="text-sm font-medium md:col-span-2">Catatan (opsional)
                <input name="catatan" value="{{ old('catatan') }}" maxlength="500" placeholder="Supplier, nomor nota, atau keterangan"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>
            <button class="rounded-lg bg-amber-900 px-4 py-2 font-semibold text-white md:col-span-3">Simpan Pembelian & Tambah Stok</button>
        </form>
    </section>

    {{-- Penyesuaian menyimpan alasan; pilihan arah hanya berlaku untuk jenis Opname. --}}
    <section class="mb-6 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <h3 class="mb-2 text-lg font-bold">Penyesuaian Stok</h3>
        <p class="mb-4 text-sm text-stone-500">Catat bahan rusak atau selisih opname. Alasan wajib diisi; pengurangan tidak dapat melebihi stok tersedia.</p>
        <form action="{{ route('manajer.stok-masuk.penyesuaian') }}" method="POST" class="grid gap-4 md:grid-cols-2">
            @csrf
            <label class="text-sm font-medium">Jenis penyesuaian
                <select id="jenisPenyesuaian" name="jenis" required class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
                    <option value="Rusak" @selected(old('jenis') === 'Rusak')>Bahan rusak</option>
                    <option value="Opname" @selected(old('jenis', 'Opname') === 'Opname')>Opname stok</option>
                </select>
            </label>
            <label class="text-sm font-medium">Bahan
                <select name="id_bahan" required class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
                    @foreach($bahans as $bahan)
                        <option value="{{ $bahan->id_bahan }}" @selected((string) old('id_bahan') === (string) $bahan->id_bahan)>
                            {{ $bahan->nama_bahan }} (stok {{ number_format((float) $bahan->stok, 2, ',', '.') }} {{ $bahan->satuan_dasar }})
                        </option>
                    @endforeach
                </select>
            </label>
            <label id="arahPenyesuaianWrap" class="text-sm font-medium">Arah perubahan opname
                <select id="arahPenyesuaian" name="arah" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
                    <option value="Kurang" @selected(old('arah', 'Kurang') === 'Kurang')>Kurangi stok</option>
                    <option value="Tambah" @selected(old('arah') === 'Tambah')>Tambah stok</option>
                </select>
            </label>
            <label class="text-sm font-medium">Jumlah
                <input type="number" name="jumlah" value="{{ old('jumlah') }}" min="0.01" step="0.01" required
                       class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>
            <label class="text-sm font-medium md:col-span-2">Alasan (wajib)
                <input name="alasan" value="{{ old('alasan') }}" maxlength="500" required
                       placeholder="Contoh: susu tumpah saat penyimpanan atau hasil hitung fisik"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2">
            </label>
            <button class="rounded-lg bg-amber-900 px-4 py-2 font-semibold text-white md:col-span-2">Simpan Penyesuaian Stok</button>
        </form>
    </section>

    {{-- Riwayat pembelian dan audit penyesuaian ditampilkan terpisah agar mudah ditelusuri. --}}
    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <h3 class="border-b border-stone-200 p-5 text-lg font-bold">Riwayat Stok Masuk / Pembelian</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-600">
                    <tr><th class="p-4">Tanggal</th><th class="p-4">Bahan</th><th class="p-4">Jumlah</th><th class="p-4">Harga/satuan</th><th class="p-4">Pengeluaran</th><th class="p-4">Dicatat oleh</th><th class="p-4">Catatan</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($riwayats as $riwayat)
                        <tr>
                            <td class="p-4">{{ $riwayat->tanggal->format('d/m/Y') }}</td>
                            <td class="p-4">{{ $riwayat->bahan?->nama_bahan ?? 'Bahan tidak tersedia' }}</td>
                            <td class="p-4">{{ number_format((float) $riwayat->jumlah, 2, ',', '.') }} {{ $riwayat->bahan?->satuan_dasar }}</td>
                            <td class="p-4">{{ $riwayat->harga_satuan_beli === null ? '-' : 'Rp '.number_format((float) $riwayat->harga_satuan_beli, 0, ',', '.') }}</td>
                            <td class="p-4">Rp {{ number_format((float) $riwayat->total_pengeluaran, 0, ',', '.') }}</td>
                            <td class="p-4">{{ $riwayat->user?->nama ?? '-' }}</td>
                            <td class="p-4">{{ $riwayat->catatan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-8 text-center text-stone-500">Belum ada pembelian atau stok masuk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mt-6 overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <h3 class="border-b border-stone-200 p-5 text-lg font-bold">Riwayat Penyesuaian Stok</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-600">
                    <tr><th class="p-4">Waktu</th><th class="p-4">Bahan</th><th class="p-4">Jenis</th><th class="p-4">Perubahan</th><th class="p-4">Alasan</th><th class="p-4">Dicatat oleh</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($penyesuaians as $penyesuaian)
                        <tr>
                            <td class="p-4">{{ $penyesuaian->created_at->format('d/m/Y H:i') }}</td>
                            <td class="p-4">{{ $penyesuaian->bahan?->nama_bahan ?? 'Bahan tidak tersedia' }}</td>
                            <td class="p-4">{{ $penyesuaian->jenis === 'Rusak' ? 'Bahan rusak' : 'Opname' }}</td>
                            <td class="p-4 {{ (float) $penyesuaian->perubahan < 0 ? 'text-red-700' : 'text-green-700' }}">
                                {{ (float) $penyesuaian->perubahan > 0 ? '+' : '' }}{{ number_format((float) $penyesuaian->perubahan, 2, ',', '.') }} {{ $penyesuaian->bahan?->satuan_dasar }}
                            </td>
                            <td class="p-4">{{ $penyesuaian->alasan }}</td>
                            <td class="p-4">{{ $penyesuaian->user?->nama ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-stone-500">Belum ada penyesuaian stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <script>
        // Tampilkan pilihan arah hanya untuk opname; validasi server tetap menjadi pemeriksaan utama.
        document.addEventListener('DOMContentLoaded', function () {
            const jenis = document.getElementById('jenisPenyesuaian');
            const arahWrap = document.getElementById('arahPenyesuaianWrap');
            const arah = document.getElementById('arahPenyesuaian');

            function tampilkanArahOpname() {
                const isOpname = jenis.value === 'Opname';
                arahWrap.hidden = !isOpname;
                arah.disabled = !isOpname;
                arah.required = isOpname;
            }

            jenis.addEventListener('change', tampilkanArahOpname);
            tampilkanArahOpname();
        });
    </script>
@endsection
