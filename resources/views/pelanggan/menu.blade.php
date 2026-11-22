@extends('layouts.pelanggan')

@section('title', 'Menu')

@section('content')
    {{-- Halaman ini menyediakan alur pelanggan memilih menu, meja, ukuran, dan metode bayar. --}}
    <h1>Pesan Menu</h1>
    <p class="muted">Pilih menu dan jumlah porsi. Harga yang tampil disimpan pada pesanan saat dibuat.</p>
    <div class="notice warning">Happy Hour 14.00-16.00: diskon 20% untuk menu Minuman. Promo diterapkan otomatis saat pesanan dibuat.</div>
    @if($pesananAktif)
        {{-- Pesanan berstatus Baru membatasi pembuatan transaksi berikutnya sampai diproses Kasir. --}}
        <section class="card">
            <h2>Pesanan Baru Anda masih aktif</h2>
            <p>Anda hanya dapat memiliki satu pesanan berstatus Baru. Tunggu kasir memproses pesanan ini sebelum membuat pesanan berikutnya.</p>
            <a class="button" href="{{ route('pelanggan.pesanan.show', $pesananAktif->id_pesanan) }}">
                Pantau {{ $pesananAktif->kode_pesanan }}
            </a>
        </section>
    @else
    {{-- Data form dikirim ke controller pelanggan; PesananService menghitung harga dan stok di server. --}}
    <form action="{{ route('pelanggan.pesanan.store') }}" method="POST">
        @csrf
        <div class="grid two">
            <label>Nomor meja
                <select name="no_meja" required>
                    @for($meja = 1; $meja <= 10; $meja++)
                        <option value="{{ $meja }}" @selected((int) old('no_meja', 1) === $meja)>Meja {{ $meja }}</option>
                    @endfor
                </select>
            </label>
            <label>Metode pembayaran
                <select name="metode_bayar" required>
                    <option value="Tunai" @selected(old('metode_bayar') === 'Tunai')>Tunai</option>
                    <option value="QRIS" @selected(old('metode_bayar') === 'QRIS')>QRIS</option>
                </select>
            </label>
        </div>

        {{-- Status ketersediaan berasal dari model Menu dan menentukan apakah pilihan dapat dicentang. --}}
        @forelse($menus as $index => $menu)
            @php($ketersediaan = $menu->cekKetersediaan())
            <article class="card">
                <div class="row">
                    <div>
                        <h2>{{ $menu->nama_menu }}</h2>
                        <p class="muted">{{ $menu->kategori }}</p>
                        <p class="price">Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}</p>
                        @if(mb_strtolower(trim($menu->kategori)) === 'minuman')
                            <p class="muted">Large: Rp {{ number_format((float) $menu->harga_jual + 5000, 0, ',', '.') }}</p>
                        @endif
                    </div>
                    <span class="badge">{{ $ketersediaan['status_label'] }}</span>
                </div>
                <div class="row" style="margin-top:14px;align-items:flex-end">
                    <label>
                        <input type="checkbox" name="items[{{ $index }}][id_menu]" value="{{ $menu->id_menu }}"
                               @disabled(!$ketersediaan['tersedia'])
                               onchange="document.getElementById('jumlah-{{ $index }}').disabled = !this.checked; const ukuran = document.getElementById('ukuran-{{ $index }}'); if (ukuran) ukuran.disabled = !this.checked">
                        Pilih menu
                    </label>
                    <label style="width:105px">Porsi
                        <input id="jumlah-{{ $index }}" type="number" name="items[{{ $index }}][jumlah]"
                               min="1" max="99" value="1" disabled required>
                    </label>
                    @if(mb_strtolower(trim($menu->kategori)) === 'minuman')
                        <label style="width:140px">Ukuran
                            <select id="ukuran-{{ $index }}" name="items[{{ $index }}][ukuran]" disabled>
                                <option value="Regular" @selected(old("items.{$index}.ukuran", 'Regular') === 'Regular')>Regular</option>
                                <option value="Large" @selected(old("items.{$index}.ukuran") === 'Large')>Large (+Rp 5.000)</option>
                            </select>
                        </label>
                    @endif
                </div>
            </article>
        @empty
            <div class="card">Belum ada menu aktif.</div>
        @endforelse

        <button type="submit" class="full">Buat Pesanan</button>
    </form>
    @endif
@endsection
