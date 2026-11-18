@extends('layouts.pelanggan')

@section('title', 'Menu')

@section('content')
    <h1>Pesan Menu</h1>
    <p class="muted">Pilih menu dan jumlah porsi. Harga yang tampil disimpan pada pesanan saat dibuat.</p>
    @if($pesananAktif)
        <section class="card">
            <h2>Pesanan Baru Anda masih aktif</h2>
            <p>Anda hanya dapat memiliki satu pesanan berstatus Baru. Tunggu kasir memproses pesanan ini sebelum membuat pesanan berikutnya.</p>
            <a class="button" href="{{ route('pelanggan.pesanan.show', $pesananAktif->id_pesanan) }}">
                Pantau {{ $pesananAktif->kode_pesanan }}
            </a>
        </section>
    @else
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

        @forelse($menus as $index => $menu)
            @php($ketersediaan = $menu->cekKetersediaan())
            <article class="card">
                <div class="row">
                    <div>
                        <h2>{{ $menu->nama_menu }}</h2>
                        <p class="muted">{{ $menu->kategori }}</p>
                        <p class="price">Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}</p>
                    </div>
                    <span class="badge">{{ $ketersediaan['status_label'] }}</span>
                </div>
                <div class="row" style="margin-top:14px">
                    <label>
                        <input type="checkbox" name="items[{{ $index }}][id_menu]" value="{{ $menu->id_menu }}"
                               @disabled(!$ketersediaan['tersedia'])
                               onchange="document.getElementById('jumlah-{{ $index }}').disabled = !this.checked">
                        Pilih menu
                    </label>
                    <label style="width:105px">Porsi
                        <input id="jumlah-{{ $index }}" type="number" name="items[{{ $index }}][jumlah]"
                               min="1" max="99" value="1" disabled required>
                    </label>
                </div>
            </article>
        @empty
            <div class="card">Belum ada menu aktif.</div>
        @endforelse

        <button type="submit" class="full">Buat Pesanan</button>
    </form>
    @endif
@endsection
