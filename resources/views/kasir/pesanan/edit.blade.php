@extends('layouts.staf')

@section('title', 'Edit Pesanan')

@section('content')
    {{-- Form menyusun ulang item pesanan aktif; controller/service memvalidasi status dan stok saat simpan. --}}
    <div class="mb-7">
        <a href="{{ route('kasir.pesanan.show', $pesanan->id_pesanan) }}"
           class="text-sm text-amber-800 hover:text-amber-950">
            ← Kembali ke Detail Pesanan
        </a>
        <h2 class="mt-3 text-2xl font-bold text-stone-800">
            Edit Pesanan {{ $pesanan->kode_pesanan }}
        </h2>
        <p class="mt-1 text-stone-500">
            Perubahan harga dan total disimpan sebagai snapshot baru untuk transaksi ini.
        </p>
    </div>

    {{-- Method spoofing mengirim PUT melalui form HTML yang hanya mendukung GET/POST. --}}
    <form action="{{ route('kasir.pesanan.update', $pesanan->id_pesanan) }}" method="POST"
          class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <section class="space-y-6 lg:col-span-2">
                <div class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
                    <h3 class="mb-4 text-lg font-bold text-stone-800">Item Pesanan</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-stone-50 text-stone-600">
                                <tr>
                                    <th class="p-3">Menu</th>
                                    <th class="p-3">Ukuran</th>
                                    <th class="p-3">Jumlah</th>
                                    <th class="p-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="order-items" class="divide-y divide-stone-100"></tbody>
                        </table>
                    </div>

                    <template id="menu-options">
                        <option value="">Pilih menu</option>
                        @foreach($menus as $menu)
                            <option value="{{ $menu->id_menu }}" data-kategori="{{ $menu->kategori }}">
                                {{ $menu->nama_menu }} — Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </template>

                    <button type="button" id="add-item"
                            class="mt-4 rounded-lg bg-stone-100 px-4 py-2 font-semibold text-stone-800 hover:bg-stone-200">
                        + Tambah Menu
                    </button>
                </div>
            </section>

            <section class="space-y-6">
                <div class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
                    <h3 class="mb-5 text-lg font-bold text-stone-800">Informasi Pesanan</h3>

                    <label class="mb-5 block text-sm font-medium text-stone-700">
                        Nomor Meja
                        <select name="no_meja" required
                                class="mt-2 w-full rounded-lg border border-stone-300 p-3">
                            @for($meja = 1; $meja <= 10; $meja++)
                                <option value="{{ $meja }}" @selected(old('no_meja', $pesanan->no_meja) == $meja)>
                                    Meja {{ $meja }}
                                </option>
                            @endfor
                        </select>
                    </label>

                    <label class="block text-sm font-medium text-stone-700">
                        Metode Pembayaran
                        <select name="metode_bayar" required
                                class="mt-2 w-full rounded-lg border border-stone-300 p-3">
                            @foreach(['Tunai', 'QRIS'] as $metode)
                                <option value="{{ $metode }}" @selected(old('metode_bayar', $pesanan->metode_bayar) === $metode)>
                                    {{ $metode }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <div class="rounded-xl bg-amber-950 p-6 text-white shadow-sm">
                    <p class="font-semibold">Status saat ini: {{ $pesanan->status }}</p>
                    <p class="mt-2 text-sm text-amber-200">
                        Stok lama akan dikembalikan sementara dan dihitung ulang dalam satu transaksi. Jika stok menu baru kurang, perubahan dibatalkan.
                    </p>
                    <button type="submit"
                            class="mt-5 w-full rounded-lg bg-white py-3 font-bold text-amber-950 hover:bg-amber-100">
                        Simpan Perubahan
                    </button>
                </div>
            </section>
        </div>
    </form>

    <script>
        // Isi awal berasal dari item lama (atau input gagal terakhir) agar form dapat diedit kembali.
        document.addEventListener('DOMContentLoaded', function () {
            const list = document.getElementById('order-items');
            const options = document.getElementById('menu-options').innerHTML;
            const initialItems = @js(old('items', $pesanan->detailPesanans->map(fn ($detail) => [
                'id_menu' => $detail->id_menu,
                'jumlah' => $detail->jumlah,
                'ukuran' => $detail->ukuran ?? 'Regular',
            ])->values()));

            function addItem(item = {}) {
                // Bangun satu baris input dengan nama items[index][...] agar sesuai format validasi server.
                const index = list.children.length;
                const row = document.createElement('tr');
                const menuCell = document.createElement('td');
                const ukuranCell = document.createElement('td');
                const quantityCell = document.createElement('td');
                const actionCell = document.createElement('td');
                const menu = document.createElement('select');
                const ukuran = document.createElement('select');
                const quantity = document.createElement('input');
                const remove = document.createElement('button');

                menu.name = `items[${index}][id_menu]`;
                menu.required = true;
                menu.className = 'w-full rounded-lg border border-stone-300 p-2';
                menu.innerHTML = options;
                menu.value = String(item.id_menu || '');

                ukuran.name = `items[${index}][ukuran]`;
                ukuran.className = 'w-full rounded-lg border border-stone-300 p-2';
                ukuran.innerHTML = '<option value="Regular">Regular</option><option value="Large">Large (+Rp 5.000)</option>';
                ukuran.value = item.ukuran || 'Regular';

                quantity.type = 'number';
                quantity.name = `items[${index}][jumlah]`;
                quantity.min = '1';
                quantity.step = '1';
                quantity.required = true;
                quantity.value = item.jumlah || 1;
                quantity.className = 'w-24 rounded-lg border border-stone-300 p-2';

                remove.type = 'button';
                remove.textContent = 'Hapus';
                remove.className = 'font-semibold text-red-700 hover:text-red-900';
                remove.addEventListener('click', function () {
                    // Setelah baris dihapus, susun ulang indeks field agar semua item terbaca berurutan.
                    row.remove();
                    Array.from(list.children).forEach(function (itemRow, newIndex) {
                        const selects = itemRow.querySelectorAll('select');
                        selects[0].name = `items[${newIndex}][id_menu]`;
                        selects[1].name = `items[${newIndex}][ukuran]`;
                        itemRow.querySelector('input').name = `items[${newIndex}][jumlah]`;
                    });
                });

                menuCell.className = 'p-3';
                ukuranCell.className = 'p-3';
                quantityCell.className = 'p-3';
                actionCell.className = 'p-3';
                menuCell.appendChild(menu);
                quantityCell.appendChild(quantity);
                actionCell.appendChild(remove);
                ukuranCell.appendChild(ukuran);
                row.append(menuCell, ukuranCell, quantityCell, actionCell);
                list.appendChild(row);

                function updateUkuran() {
                    // Ukuran hanya diwajibkan untuk kategori minuman; selain itu selalu gunakan Regular.
                    const isMinuman = menu.selectedOptions[0]?.dataset.kategori?.trim().toLowerCase() === 'minuman';
                    ukuranCell.hidden = !isMinuman;
                    ukuran.disabled = !isMinuman;
                    ukuran.required = isMinuman;

                    if (!isMinuman) {
                        ukuran.value = 'Regular';
                    }
                }

                menu.addEventListener('change', updateUkuran);
                updateUkuran();
            }

            initialItems.forEach(addItem);
            document.getElementById('add-item').addEventListener('click', function () {
                addItem();
            });
        });
    </script>
@endsection
