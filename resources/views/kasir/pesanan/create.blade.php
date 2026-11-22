
@extends('layouts.staf')

@section('title', 'Buat Pesanan')

@section('content')

{{-- Form utama pembuatan transaksi; data item dikirim sebagai array ke PesananService. --}}
<div class="mb-7">
    <a href="{{ route('kasir.pesanan.index') }}"
       class="text-amber-800 hover:text-amber-950 text-sm">
        ← Kembali ke Daftar Pesanan
    </a>

    <h2 class="text-2xl font-bold text-stone-800 mt-3">
        Buat Pesanan Baru
    </h2>

    <p class="text-stone-500 mt-1">
        Pilih menu dan masukkan detail pesanan pelanggan.
    </p>
</div>

<form action="{{ route('kasir.pesanan.store') }}" method="POST">
    @csrf

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Pilihan menu, ukuran, dan porsi dirender menjadi item keranjang melalui JavaScript. --}}
        <div class="lg:col-span-2 space-y-6">

            <div class="bg-white rounded-xl border border-stone-200 p-6 shadow-sm">

                <h3 class="font-bold text-lg text-stone-800 mb-5">
                    Pilih Menu
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div>
                        <label class="block text-sm font-medium mb-2">
                            Nama Menu
                        </label>

                        <select id="menuSelect"
                                class="w-full border border-stone-300 rounded-lg p-3">
                            <option value="">-- Pilih Menu --</option>

                            @foreach($menus as $menu)
                                @if($menu->is_aktif && $menu->reseps->isNotEmpty())
                                    <option
                                        value="{{ $menu->id_menu }}"
                                        data-nama="{{ $menu->nama_menu }}"
                                        data-harga="{{ $menu->harga_jual }}"
                                        data-kategori="{{ $menu->kategori }}">
                                        {{ $menu->nama_menu }} -
                                        Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div id="ukuranContainer" class="hidden">
                        <label class="block text-sm font-medium mb-2">
                            Ukuran Minuman
                        </label>
                        <select id="ukuranMenu" class="w-full border border-stone-300 rounded-lg p-3">
                            <option value="Regular">Regular</option>
                            <option value="Large">Large (+Rp 5.000)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">
                            Jumlah Porsi
                        </label>

                        <input type="number"
                               id="jumlahMenu"
                               min="1"
                               value="1"
                               class="w-full border border-stone-300 rounded-lg p-3">
                    </div>

                </div>

                <button type="button"
                        id="tambahMenu"
                        class="mt-4 bg-amber-900 hover:bg-amber-800 text-white px-5 py-3 rounded-lg font-semibold">
                    + Tambahkan Menu
                </button>

            </div>

            {{-- Keranjang memperlihatkan item yang akan dikirim sebelum pesanan disimpan. --}}
            <div class="bg-white rounded-xl border border-stone-200 p-6 shadow-sm">

                <h3 class="font-bold text-lg text-stone-800 mb-5">
                    Keranjang Pesanan
                </h3>

                <div class="overflow-x-auto">

                    <table class="w-full text-sm text-left">

                        <thead class="bg-stone-50 text-stone-600">
                            <tr>
                                <th class="p-3">Menu</th>
                                <th class="p-3">Harga</th>
                                <th class="p-3">Jumlah</th>
                                <th class="p-3">Subtotal</th>
                                <th class="p-3">Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="keranjang">
                            <tr>
                                <td colspan="5"
                                    class="p-6 text-center text-stone-400">
                                    Belum ada menu dipilih.
                                </td>
                            </tr>
                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        {{-- Data meja/pembayaran dan ringkasan total melengkapi transaksi. --}}
        <div class="space-y-6">

            <div class="bg-white rounded-xl border border-stone-200 p-6 shadow-sm">

                <h3 class="font-bold text-lg text-stone-800 mb-5">
                    Informasi Pesanan
                </h3>

                <div class="mb-5">
                    <label class="block text-sm font-medium mb-2">
                        Nomor Meja
                    </label>

                    <select name="no_meja"
                            required
                            class="w-full border border-stone-300 rounded-lg p-3">

                        <option value="">-- Pilih Meja --</option>

                        @for($i = 1; $i <= 10; $i++)
                            <option value="{{ $i }}"
                                @selected(old('no_meja') == $i)>
                                Meja {{ $i }}
                            </option>
                        @endfor

                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">
                        Metode Pembayaran
                    </label>

                    <select name="metode_bayar"
                            required
                            class="w-full border border-stone-300 rounded-lg p-3">

                        <option value="">-- Pilih Pembayaran --</option>
                        <option value="Tunai">Tunai</option>
                        <option value="QRIS">QRIS</option>

                    </select>
                </div>

            </div>

            <div class="bg-amber-950 text-white rounded-xl p-6 shadow-sm">

                <h3 class="font-bold text-lg mb-4">
                    Ringkasan Pembayaran
                </h3>

                <div class="space-y-3 text-sm">

                    <div class="flex justify-between">
                        <span class="text-amber-200">Subtotal</span>
                        <span id="subtotal">Rp 0</span>
                    </div>

                    <div id="barisDiskon" class="hidden flex justify-between">
                        <span class="text-amber-200">Diskon Happy Hour (20%)</span>
                        <span id="diskon">-Rp 0</span>
                    </div>

                    <div class="flex justify-between">
                        <span class="text-amber-200">Service (5%)</span>
                        <span id="service">Rp 0</span>
                    </div>

                    <div class="flex justify-between">
                        <span class="text-amber-200">Pajak (10%)</span>
                        <span id="pajak">Rp 0</span>
                    </div>

                    <div class="border-t border-amber-800 pt-4 flex justify-between font-bold text-lg">
                        <span>Total</span>
                        <span id="total">Rp 0</span>
                    </div>

                </div>

                <button type="submit"
                        id="simpanPesanan"
                        disabled
                        class="w-full mt-6 bg-white text-amber-950 hover:bg-amber-100 disabled:opacity-40 disabled:cursor-not-allowed py-3 rounded-lg font-bold">
                    Simpan Pesanan
                </button>

            </div>

        </div>

    </div>

</form>

<script>
// Script mengelola keranjang dan pratinjau harga; server tetap menghitung ulang nilai final.
document.addEventListener('DOMContentLoaded', function () {

    const menuSelect = document.getElementById('menuSelect');
    const ukuranContainer = document.getElementById('ukuranContainer');
    const ukuranMenu = document.getElementById('ukuranMenu');
    const jumlahMenu = document.getElementById('jumlahMenu');
    const tambahMenu = document.getElementById('tambahMenu');
    const keranjang = document.getElementById('keranjang');
    const simpanPesanan = document.getElementById('simpanPesanan');
    const barisDiskon = document.getElementById('barisDiskon');
    const promoAktif = @js($promoAktif);

    let items = [];

    const rupiah = (angka) => {
        // Format angka menggunakan pemisah ribuan sesuai kebiasaan penulisan Rupiah.
        return 'Rp ' + Number(angka).toLocaleString('id-ID');
    };

    function hitungTotal() {
        // Perbarui subtotal, promo, service, pajak, total, dan status tombol simpan.
        const subtotal = items.reduce((total, item) => {
            return total + (item.harga * item.jumlah);
        }, 0);

        const diskon = promoAktif
            ? items.reduce((total, item) => total + (item.isMinuman ? item.harga * item.jumlah * 0.2 : 0), 0)
            : 0;
        const subtotalSetelahDiskon = subtotal - diskon;
        const service = subtotalSetelahDiskon * 0.05;
        const pajak = subtotalSetelahDiskon * 0.10;
        const total = subtotalSetelahDiskon + service + pajak;

        document.getElementById('subtotal').textContent = rupiah(subtotal);
        document.getElementById('diskon').textContent = '-' + rupiah(diskon);
        barisDiskon.classList.toggle('hidden', diskon === 0);
        document.getElementById('service').textContent = rupiah(service);
        document.getElementById('pajak').textContent = rupiah(pajak);
        document.getElementById('total').textContent = rupiah(total);

        simpanPesanan.disabled = items.length === 0;
    }

    function tampilkanKeranjang() {
        // Gambar ulang tabel keranjang dari array items setelah ada perubahan pilihan.
        keranjang.innerHTML = '';

        if (items.length === 0) {
            keranjang.innerHTML = `
                <tr>
                    <td colspan="5" class="p-6 text-center text-stone-400">
                        Belum ada menu dipilih.
                    </td>
                </tr>
            `;

            hitungTotal();
            return;
        }

        items.forEach((item, index) => {

            const subtotal = item.harga * item.jumlah;

            const row = document.createElement('tr');
            row.className = 'border-t border-stone-100';

            const nama = document.createElement('td');
            nama.className = 'p-3 font-medium';
            nama.textContent = item.isMinuman ? `${item.nama} (${item.ukuran})` : item.nama;

            const harga = document.createElement('td');
            harga.className = 'p-3';
            harga.textContent = rupiah(item.harga);

            const jumlah = document.createElement('td');
            jumlah.className = 'p-3';
            jumlah.textContent = item.jumlah;

            const total = document.createElement('td');
            total.className = 'p-3 font-semibold';
            total.textContent = rupiah(subtotal);

            const aksi = document.createElement('td');
            aksi.className = 'p-3';

            const hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.textContent = 'Hapus';
            hapus.className = 'text-red-600 hover:text-red-800 font-semibold';

            hapus.addEventListener('click', function () {
                items.splice(index, 1);
                tampilkanKeranjang();
            });

            aksi.appendChild(hapus);

            row.append(nama, harga, jumlah, total, aksi);
            keranjang.appendChild(row);

            const hiddenId = document.createElement('input');
            hiddenId.type = 'hidden';
            hiddenId.name = `items[${index}][id_menu]`;
            hiddenId.value = item.id;

            const hiddenJumlah = document.createElement('input');
            hiddenJumlah.type = 'hidden';
            hiddenJumlah.name = `items[${index}][jumlah]`;
            hiddenJumlah.value = item.jumlah;

            const hiddenUkuran = document.createElement('input');
            hiddenUkuran.type = 'hidden';
            hiddenUkuran.name = `items[${index}][ukuran]`;
            hiddenUkuran.value = item.ukuran;

            keranjang.appendChild(
                document.createElement('tr')
            ).appendChild(
                Object.assign(document.createElement('td'), {
                    colSpan: 5
                })
            ).append(hiddenId, hiddenJumlah, ...(item.isMinuman ? [hiddenUkuran] : []));
        });

        hitungTotal();
    }

    menuSelect.addEventListener('change', function () {
        const option = menuSelect.selectedOptions[0];
        const isMinuman = option?.dataset.kategori?.trim().toLowerCase() === 'minuman';

        ukuranContainer.classList.toggle('hidden', !isMinuman);
        ukuranMenu.value = 'Regular';
    });

    // Tombol tambah menyalin pilihan katalog ke keranjang lokal untuk pratinjau.
    tambahMenu.addEventListener('click', function () {

        const option = menuSelect.selectedOptions[0];
        const id = menuSelect.value;
        const jumlah = Number(jumlahMenu.value);

        if (!id) {
            alert('Silakan pilih menu terlebih dahulu.');
            return;
        }

        if (!Number.isInteger(jumlah) || jumlah < 1) {
            alert('Jumlah porsi minimal 1.');
            return;
        }

        const nama = option.dataset.nama;
        const isMinuman = option.dataset.kategori?.trim().toLowerCase() === 'minuman';
        const ukuran = isMinuman ? ukuranMenu.value : 'Regular';
        const harga = Number(option.dataset.harga) + (isMinuman && ukuran === 'Large' ? 5000 : 0);

        const existing = items.find(item => item.id === id && item.ukuran === ukuran);

        if (existing) {
            existing.jumlah += jumlah;
        } else {
            items.push({
                id: id,
                nama: nama,
                harga: harga,
                jumlah: jumlah,
                isMinuman: isMinuman,
                ukuran: ukuran
            });
        }

        menuSelect.value = '';
        ukuranContainer.classList.add('hidden');
        ukuranMenu.value = 'Regular';
        jumlahMenu.value = 1;

        tampilkanKeranjang();
    });

    tampilkanKeranjang();

});
</script>

@endsection
