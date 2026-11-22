
@extends('layouts.staf')

@section('title', 'Daftar Pesanan')

@section('content')

{{-- Daftar transaksi dapat difilter; aksi yang tampil mengikuti status setiap pesanan. --}}
<div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-stone-800">
            Daftar Pesanan
        </h2>
        <p class="text-stone-500 mt-1">
            Kelola dan pantau pesanan pelanggan.
        </p>
    </div>

    <a href="{{ route('kasir.pesanan.create') }}"
       class="bg-amber-900 hover:bg-amber-800 text-white px-5 py-3 rounded-xl font-semibold text-center">
        + Buat Pesanan
    </a>
</div>

{{-- Parameter pencarian, status, dan tanggal dikirim sebagai query string ke controller. --}}
<div class="bg-white rounded-xl shadow-sm border border-stone-200 p-5 mb-6">

    <form action="{{ route('kasir.pesanan.index') }}"
          method="GET"
          class="grid grid-cols-1 md:grid-cols-4 gap-4">

        <div>
            <label class="block text-sm font-medium text-stone-700 mb-2">
                Cari Pesanan
            </label>

            <input type="search"
                   id="live-search"
                   data-live-search
                   name="cari"
                   value="{{ request('cari') }}"
                   placeholder="Nomor pesanan atau meja"
                   class="w-full border border-stone-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-amber-700 outline-none">
        </div>

        <div>
            <label class="block text-sm font-medium text-stone-700 mb-2">
                Status
            </label>

            <select name="status"
                    class="w-full border border-stone-300 rounded-lg px-3 py-2">
                <option value="">Semua Status</option>
                <option value="Baru" @selected(request('status') === 'Baru')>Baru</option>
                <option value="Diproses" @selected(request('status') === 'Diproses')>Diproses</option>
                <option value="Selesai" @selected(request('status') === 'Selesai')>Selesai</option>
                <option value="Dibatalkan" @selected(request('status') === 'Dibatalkan')>Dibatalkan</option>
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-stone-700 mb-2">
                Tanggal
            </label>

            <input type="date"
                   name="tanggal"
                   value="{{ request('tanggal') }}"
                   class="w-full border border-stone-300 rounded-lg px-3 py-2">
        </div>

        <div class="flex items-end gap-2">
            <button type="submit"
                    class="bg-amber-900 hover:bg-amber-800 text-white px-4 py-2 rounded-lg flex-1">
                Cari
            </button>

            <a href="{{ route('kasir.pesanan.index') }}"
               class="bg-stone-200 hover:bg-stone-300 text-stone-700 px-4 py-2 rounded-lg">
                Reset
            </a>
        </div>

    </form>
</div>

{{-- Tabel mempertahankan akses detail, sedangkan edit/status/batal hanya muncul untuk status yang diizinkan. --}}
<div class="bg-white rounded-xl shadow-sm border border-stone-200 overflow-hidden">

    <div class="p-5 border-b border-stone-200">
        <h3 class="font-bold text-lg text-stone-800">
            Riwayat Transaksi
        </h3>
    </div>

    <div class="overflow-x-auto">

        <table class="w-full text-sm text-left">

            <thead class="bg-stone-50 text-stone-600">
                <tr>
                    <th class="px-5 py-4">Nomor Pesanan</th>
                    <th class="px-5 py-4">Pelanggan / Kasir</th>
                    <th class="px-5 py-4">Meja</th>
                    <th class="px-5 py-4">Pembayaran</th>
                    <th class="px-5 py-4">Total</th>
                    <th class="px-5 py-4">Status</th>
                    <th class="px-5 py-4">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-stone-100">

                @forelse($pesanans as $pesanan)

                    <tr class="hover:bg-amber-50/50">

                        <td class="px-5 py-4 font-semibold text-amber-950">
                            {{ $pesanan->kode_pesanan }}
                        </td>

                        <td class="px-5 py-4">
                            {{ $pesanan->user->nama ?? 'Pengguna tidak ditemukan' }}
                        </td>

                        <td class="px-5 py-4">
                            Meja {{ $pesanan->no_meja }}
                        </td>

                        <td class="px-5 py-4">
                            {{ $pesanan->metode_bayar }}
                        </td>

                        <td class="px-5 py-4 font-semibold">
                            Rp {{ number_format($pesanan->total, 0, ',', '.') }}
                        </td>

                        <td class="px-5 py-4">

                            @php
                                $warnaStatus = [
                                    'Baru' => 'bg-blue-100 text-blue-700',
                                    'Diproses' => 'bg-yellow-100 text-yellow-700',
                                    'Selesai' => 'bg-green-100 text-green-700',
                                    'Dibatalkan' => 'bg-red-100 text-red-700',
                                ];
                            @endphp

                            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $warnaStatus[$pesanan->status] ?? 'bg-stone-100 text-stone-700' }}">
                                {{ $pesanan->status }}
                            </span>

                        </td>

                        <td class="px-5 py-4">
                            <div class="flex flex-wrap items-center gap-3">
                                <a href="{{ route('kasir.pesanan.show', $pesanan->id_pesanan) }}"
                                   class="text-amber-800 hover:text-amber-950 font-semibold">
                                    Detail
                                </a>

                                @if(in_array($pesanan->status, ['Baru', 'Diproses'], true))
                                    <a href="{{ route('kasir.pesanan.edit', $pesanan->id_pesanan) }}"
                                       class="text-stone-700 hover:text-stone-950 font-semibold">
                                        Edit
                                    </a>
                                @endif

                                @if(in_array($pesanan->status, ['Baru', 'Diproses'], true))
                                    <form action="{{ route('kasir.pesanan.ubah-status', $pesanan->id_pesanan) }}"
                                          method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg bg-amber-900 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-800">
                                            {{ $pesanan->status === 'Baru' ? 'Proses' : 'Selesaikan' }}
                                        </button>
                                    </form>
                                @endif

                                @if($pesanan->status === 'Baru')
                                    <form action="{{ route('kasir.pesanan.batalkan', $pesanan->id_pesanan) }}"
                                          method="POST"
                                          onsubmit="return confirm('Hapus pesanan ini dari pesanan aktif? Pesanan akan ditandai Dibatalkan, stok dikembalikan, dan riwayat/struk tetap tersimpan.')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg bg-red-100 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-200">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7"
                            class="px-5 py-12 text-center text-stone-500">
                            Belum ada pesanan yang ditemukan.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="p-5 border-t border-stone-200">
        {{ $pesanans->links() }}
    </div>

</div>

@endsection
