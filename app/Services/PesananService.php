<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\DetailPesananBahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\User;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PesananService
{
    // Menangani aturan transaksi pesanan agar alur Kasir dan Pelanggan memakai logika stok yang sama.
    public function buatPesanan(
        User $user,
        int $noMeja,
        string $metodeBayar,
        array $items
    ): Pesanan {
        return DB::transaction(function () use ($user, $noMeja, $metodeBayar, $items) {
            // Kunci akun pelanggan agar dua permintaan bersamaan tidak membuat pesanan aktif ganda.
            if ($user->role === 'Pelanggan') {
                $user = User::whereKey($user->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($user->pesanans()->where('status', 'Baru')->exists()) {
                    throw new Exception('Anda masih memiliki pesanan berstatus Baru. Tunggu kasir memproses pesanan tersebut sebelum memesan lagi.');
                }
            }

            // Samakan tipe data item sebelum memvalidasi menu, jumlah, dan ukuran.
            $items = collect($items)->map(fn (array $item) => [
                'id_menu' => (int) ($item['id_menu'] ?? 0),
                'jumlah' => (int) ($item['jumlah'] ?? 0),
                'ukuran' => (string) ($item['ukuran'] ?? 'Regular'),
            ]);

            if ($items->isEmpty() || $items->contains(fn (array $item) => $item['id_menu'] < 1 || $item['jumlah'] < 1)) {
                throw new Exception('Pilih minimal satu menu dengan jumlah porsi yang valid.');
            }

            // Kunci menu selama transaksi supaya status dan harga yang dipakai tetap konsisten.
            $menuIds = $items->pluck('id_menu')->unique()->sort()->values();
            $menus = Menu::whereIn('id_menu', $menuIds)
                ->orderBy('id_menu')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_menu');

            foreach ($menuIds as $menuId) {
                $menu = $menus->get($menuId);

                if (! $menu || ! $menu->is_aktif) {
                    throw new Exception('Menu yang dipilih tidak tersedia.');
                }
            }

            $waktuPesanan = now();
            // Harga dan diskon dihitung di server, bukan dipercaya dari nilai yang dikirim browser.
            $items = $this->applyHargaItem(
                $items,
                $menus,
                $this->isPromoHappyHour($waktuPesanan)
            );

            $reseps = Resep::whereIn('id_menu', $menuIds)
                ->with('bahan')
                ->orderBy('id_resep')
                ->lockForUpdate()
                ->get()
                ->groupBy('id_menu');

            // Gabungkan kebutuhan bahan dari semua item sebelum stok diperiksa.
            $kebutuhanBahan = [];
            foreach ($items as $item) {
                $menuReseps = $reseps->get($item['id_menu'], collect());

                if ($menuReseps->isEmpty()) {
                    throw new Exception("Menu {$menus->get($item['id_menu'])->nama_menu} belum memiliki resep.");
                }

                foreach ($menuReseps as $resep) {
                    if (! $resep->bahan) {
                        throw new Exception('Bahan pada resep tidak ditemukan.');
                    }

                    $idBahan = $resep->id_bahan;
                    $kebutuhanBahan[$idBahan] = ($kebutuhanBahan[$idBahan] ?? 0)
                        + (float) $resep->takaran * $item['jumlah'] * $this->pengaliTakaran($item, $resep);
                }
            }

            $bahans = Bahan::whereIn('id_bahan', array_keys($kebutuhanBahan))
                ->orderBy('id_bahan')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_bahan');

            // Pastikan stok cukup untuk seluruh pesanan sebelum menyimpan perubahan apa pun.
            foreach ($kebutuhanBahan as $idBahan => $jumlahDibutuhkan) {
                $bahan = $bahans->get($idBahan);

                if (! $bahan) {
                    throw new Exception("Bahan dengan ID {$idBahan} tidak ditemukan.");
                }

                if ((float) $bahan->stok < $jumlahDibutuhkan) {
                    throw new Exception(sprintf(
                        'Stok %s tidak cukup: dibutuhkan %s %s, tersedia %s %s.',
                        $bahan->nama_bahan,
                        rtrim(rtrim(number_format($jumlahDibutuhkan, 2, ',', '.'), '0'), ','),
                        $bahan->satuan_dasar,
                        rtrim(rtrim(number_format((float) $bahan->stok, 2, ',', '.'), '0'), ','),
                        $bahan->satuan_dasar
                    ));
                }
            }

            $pembayaran = $this->hitungPembayaran($items);

            // Simpan pesanan, rincian harga, dan snapshot bahan dalam satu transaksi database.
            $pesanan = Pesanan::create([
                'id_user' => $user->id_user,
                'no_meja' => $noMeja,
                'metode_bayar' => $metodeBayar,
                'status' => 'Baru',
                ...$pembayaran,
                'created_at' => $waktuPesanan,
            ]);

            foreach ($items as $item) {
                $detail = DetailPesanan::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'id_menu' => $item['id_menu'],
                    'jumlah' => $item['jumlah'],
                    'ukuran' => $item['ukuran'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal_item' => $item['subtotal_item'],
                    'diskon_item' => $item['diskon_item'],
                ]);

                foreach ($reseps->get($item['id_menu']) as $resep) {
                    DetailPesananBahan::create([
                        'id_detail' => $detail->id_detail,
                        'id_bahan' => $resep->bahan->id_bahan,
                        'nama_bahan' => $resep->bahan->nama_bahan,
                        'satuan_dasar' => $resep->bahan->satuan_dasar,
                        'jumlah_dipakai' => round(
                            (float) $resep->takaran * $item['jumlah'] * $this->pengaliTakaran($item, $resep),
                            2
                        ),
                    ]);
                }
            }

            foreach ($kebutuhanBahan as $idBahan => $jumlahDibutuhkan) {
                $bahan = $bahans->get($idBahan);
                $bahan->stok = round((float) $bahan->stok - $jumlahDibutuhkan, 2);
                $bahan->save();
            }

            return $pesanan->load('detailPesanans.menu');
        }, 3);
    }

    // Mengganti item pesanan aktif dan menghitung ulang kebutuhan bahan serta total bayar.
    public function updatePesanan(
        Pesanan $pesanan,
        int $noMeja,
        string $metodeBayar,
        array $items
    ): Pesanan {
        return DB::transaction(function () use ($pesanan, $noMeja, $metodeBayar, $items) {
            // Penguncian mencegah dua kasir mengedit pesanan yang sama pada saat bersamaan.
            $pesanan = Pesanan::where('id_pesanan', $pesanan->id_pesanan)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($pesanan->status, ['Baru', 'Diproses'], true)) {
                throw new Exception('Hanya pesanan Baru atau Diproses yang dapat diedit.');
            }

            $detailLama = $pesanan->detailPesanans()->get();
            $menuLamaIds = $detailLama->pluck('id_menu')->map(static fn ($id): int => (int) $id)->all();
            // Kembalikan stok dari rincian lama sebelum memeriksa komposisi pesanan yang baru.
            $stokLama = $this->getKebutuhanStok($pesanan, false);
            $this->kembalikanStok($stokLama);

            $items = collect($items)->map(fn (array $item) => [
                'id_menu' => (int) ($item['id_menu'] ?? 0),
                'jumlah' => (int) ($item['jumlah'] ?? 0),
                'ukuran' => (string) ($item['ukuran'] ?? 'Regular'),
            ]);

            if ($items->isEmpty() || $items->contains(fn (array $item) => $item['id_menu'] < 1 || $item['jumlah'] < 1)) {
                throw new Exception('Pilih minimal satu menu dengan jumlah porsi yang valid.');
            }

            $menuIds = $items->pluck('id_menu')->unique()->sort()->values();
            $menus = Menu::whereIn('id_menu', $menuIds)
                ->orderBy('id_menu')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_menu');

            foreach ($menuIds as $menuId) {
                $menu = $menus->get($menuId);

                if (! $menu || (! $menu->is_aktif && ! in_array((int) $menuId, $menuLamaIds, true))) {
                    throw new Exception('Menu yang dipilih tidak tersedia.');
                }
            }

            $items = $this->applyHargaItem(
                $items,
                $menus,
                $this->isPromoHappyHour($pesanan->created_at)
            );

            $reseps = Resep::whereIn('id_menu', $menuIds)
                ->with('bahan')
                ->orderBy('id_resep')
                ->lockForUpdate()
                ->get()
                ->groupBy('id_menu');

            // Bangun kebutuhan bahan baru dan periksa kecukupan stok sebelum mengganti detail lama.
            $kebutuhanBaru = [];
            foreach ($items as $item) {
                $menuReseps = $reseps->get($item['id_menu'], collect());

                if ($menuReseps->isEmpty()) {
                    throw new Exception("Menu {$menus->get($item['id_menu'])->nama_menu} belum memiliki resep.");
                }

                foreach ($menuReseps as $resep) {
                    if (! $resep->bahan) {
                        throw new Exception('Bahan pada resep tidak ditemukan.');
                    }

                    $idBahan = $resep->id_bahan;
                    $kebutuhanBaru[$idBahan] = ($kebutuhanBaru[$idBahan] ?? 0)
                        + (float) $resep->takaran * $item['jumlah'] * $this->pengaliTakaran($item, $resep);
                }
            }

            $bahans = Bahan::whereIn('id_bahan', array_keys($kebutuhanBaru))
                ->orderBy('id_bahan')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_bahan');

            foreach ($kebutuhanBaru as $idBahan => $jumlahDibutuhkan) {
                $bahan = $bahans->get($idBahan);

                if (! $bahan || (float) $bahan->stok < $jumlahDibutuhkan) {
                    $namaBahan = $bahan?->nama_bahan ?? "ID {$idBahan}";
                    $stokTersedia = $bahan ? (float) $bahan->stok : 0;
                    throw new Exception(sprintf(
                        'Stok %s tidak cukup: dibutuhkan %s %s, tersedia %s %s.',
                        $namaBahan,
                        rtrim(rtrim(number_format($jumlahDibutuhkan, 2, ',', '.'), '0'), ','),
                        $bahan?->satuan_dasar ?? '',
                        rtrim(rtrim(number_format($stokTersedia, 2, ',', '.'), '0'), ','),
                        $bahan?->satuan_dasar ?? ''
                    ));
                }
            }

            $pembayaran = $this->hitungPembayaran($items);

            $pesanan->update([
                'no_meja' => $noMeja,
                'metode_bayar' => $metodeBayar,
                ...$pembayaran,
            ]);

            // Rincian lama diganti dengan rincian baru; snapshot baru menjaga riwayat stok tetap tersedia.
            $pesanan->detailPesanans()->delete();

            foreach ($items as $item) {
                $detail = DetailPesanan::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'id_menu' => $item['id_menu'],
                    'jumlah' => $item['jumlah'],
                    'ukuran' => $item['ukuran'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal_item' => $item['subtotal_item'],
                    'diskon_item' => $item['diskon_item'],
                ]);

                foreach ($reseps->get($item['id_menu']) as $resep) {
                    DetailPesananBahan::create([
                        'id_detail' => $detail->id_detail,
                        'id_bahan' => $resep->bahan->id_bahan,
                        'nama_bahan' => $resep->bahan->nama_bahan,
                        'satuan_dasar' => $resep->bahan->satuan_dasar,
                        'jumlah_dipakai' => round(
                            (float) $resep->takaran * $item['jumlah'] * $this->pengaliTakaran($item, $resep),
                            2
                        ),
                    ]);
                }
            }

            foreach ($kebutuhanBaru as $idBahan => $jumlahDibutuhkan) {
                $bahan = $bahans->get($idBahan);
                $bahan->stok = round((float) $bahan->stok - $jumlahDibutuhkan, 2);
                $bahan->save();
            }

            return $pesanan->load('detailPesanans.menu');
        }, 3);
    }

    /**
     * Membatalkan pesanan aktif dan mengembalikan stok bahan.
     */
    public function batalkanPesanan(Pesanan $pesanan): Pesanan
    {
        return DB::transaction(function () use ($pesanan) {
            $pesananTerkunci = Pesanan::where('id_pesanan', $pesanan->id_pesanan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pesananTerkunci->status !== 'Baru') {
                throw new Exception('Pesanan hanya dapat dibatalkan saat berstatus Baru.');
            }

            // Stok bahan dikembalikan sebelum pesanan ditandai batal, tetap di transaksi yang sama.
            $this->kembalikanStok($this->getKebutuhanStok($pesananTerkunci, true));

            $pesananTerkunci->update(['status' => 'Dibatalkan']);

            return $pesananTerkunci->load('detailPesanans.menu');
        }, 3);
    }

    public function isPromoHappyHour(DateTimeInterface $waktu): bool
    {
        // Waktu promo selalu dibandingkan dalam zona Jakarta, walaupun input memakai zona lain.
        $waktu = DateTimeImmutable::createFromInterface($waktu)
            ->setTimezone(new DateTimeZone('Asia/Jakarta'));
        $jam = $waktu->format('H:i:s');

        return $jam >= '14:00:00' && $jam < '16:00:00';
    }

    /**
     * @param  Collection<int, array{id_menu: int, jumlah: int, ukuran: string}>  $items
     * @param  Collection<int, Menu>  $menus
     * @return Collection<int, array{id_menu: int, jumlah: int, ukuran: ?string, harga_satuan: float, subtotal_item: float, diskon_item: float, is_minuman: bool}>
     */
    private function applyHargaItem(Collection $items, Collection $menus, bool $promoAktif): Collection
    {
        // Tetapkan ukuran, tambahan harga Large, dan diskon minuman untuk setiap item.
        return $items->map(function (array $item) use ($menus, $promoAktif): array {
            $menu = $menus->get($item['id_menu']);
            $isMinuman = mb_strtolower(trim($menu->kategori)) === 'minuman';
            $ukuran = $item['ukuran'];

            if (! in_array($ukuran, ['Regular', 'Large'], true)) {
                throw new Exception('Ukuran menu tidak valid.');
            }

            if (! $isMinuman && $ukuran === 'Large') {
                throw new Exception('Ukuran Large hanya tersedia untuk kategori Minuman.');
            }

            $harga = (float) $menu->harga_jual + ($isMinuman && $ukuran === 'Large' ? 5000 : 0);
            $subtotalItem = round($harga * $item['jumlah'], 2);

            return [
                ...$item,
                'ukuran' => $isMinuman ? $ukuran : null,
                'harga_satuan' => $harga,
                'subtotal_item' => $subtotalItem,
                'diskon_item' => $promoAktif && $isMinuman ? round($subtotalItem * 0.20, 2) : 0.0,
                'is_minuman' => $isMinuman,
            ];
        });
    }

    /**
     * @param  Collection<int, array{subtotal_item: float, diskon_item: float}>  $items
     * @return array{subtotal: float, diskon: float, service: float, pajak: float, total: float}
     */
    private function hitungPembayaran(Collection $items): array
    {
        // Diskon mengurangi dasar perhitungan service dan pajak sebelum total akhir dihitung.
        $subtotal = round((float) $items->sum('subtotal_item'), 2);
        $diskon = round((float) $items->sum('diskon_item'), 2);
        $subtotalSetelahDiskon = round($subtotal - $diskon, 2);
        $service = round($subtotalSetelahDiskon * 0.05, 2);
        $pajak = round($subtotalSetelahDiskon * 0.10, 2);

        return [
            'subtotal' => $subtotal,
            'diskon' => $diskon,
            'service' => $service,
            'pajak' => $pajak,
            'total' => round($subtotalSetelahDiskon + $service + $pajak, 2),
        ];
    }

    /**
     * @param  array{ukuran: ?string, is_minuman: bool}  $item
     */
    private function pengaliTakaran(array $item, Resep $resep): float
    {
        // Ukuran Large hanya menambah bahan berbasis berat/volume pada minuman.
        if ($item['ukuran'] !== 'Large' || ! $item['is_minuman']) {
            return 1.0;
        }

        return in_array(mb_strtolower(trim($resep->bahan->satuan_dasar)), ['g', 'ml'], true)
            ? 1.5
            : 1.0;
    }

    private function getKebutuhanStok(Pesanan $pesanan, bool $allowRecipeFallback): array
    {
        // Utamakan snapshot transaksi; resep hanya dipakai untuk pesanan lama tanpa snapshot.
        $pesanan->load('detailPesanans.bahanTerpakai', 'detailPesanans.menu.reseps.bahan');
        $kebutuhan = [];

        foreach ($pesanan->detailPesanans as $detail) {
            if ($detail->bahanTerpakai->isNotEmpty()) {
                foreach ($detail->bahanTerpakai as $snapshot) {
                    if ($snapshot->id_bahan === null) {
                        throw new Exception(
                            "Bahan {$snapshot->nama_bahan} telah dihapus dari data bahan; stok pesanan tidak dapat dipulihkan otomatis."
                        );
                    }

                    $kebutuhan[$snapshot->id_bahan] = ($kebutuhan[$snapshot->id_bahan] ?? 0)
                        + (float) $snapshot->jumlah_dipakai;
                }

                continue;
            }

            if (! $allowRecipeFallback) {
                throw new Exception(
                    'Pesanan lama ini belum memiliki snapshot pemakaian bahan sehingga tidak dapat diedit dengan aman.'
                );
            }

            if (! $detail->menu || $detail->menu->reseps->isEmpty()) {
                throw new Exception('Data menu atau resep tidak ditemukan. Stok tidak diubah.');
            }

            foreach ($detail->menu->reseps as $resep) {
                if (! $resep->bahan) {
                    throw new Exception('Data bahan pada resep tidak ditemukan. Stok tidak diubah.');
                }

                $pengaliTakaran = $detail->ukuran === 'Large'
                    && mb_strtolower(trim($detail->menu->kategori)) === 'minuman'
                    && in_array(mb_strtolower(trim($resep->bahan->satuan_dasar)), ['g', 'ml'], true)
                        ? 1.5
                        : 1.0;

                $kebutuhan[$resep->id_bahan] = ($kebutuhan[$resep->id_bahan] ?? 0)
                    + (float) $resep->takaran * (int) $detail->jumlah * $pengaliTakaran;
            }
        }

        return $kebutuhan;
    }

    private function kembalikanStok(array $kebutuhan): void
    {
        // Kunci semua bahan, validasi keberadaannya, lalu kembalikan jumlah secara konsisten.
        $bahans = Bahan::whereIn('id_bahan', array_keys($kebutuhan))
            ->orderBy('id_bahan')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_bahan');

        foreach ($kebutuhan as $idBahan => $jumlah) {
            if (! $bahans->has($idBahan)) {
                throw new Exception("Bahan dengan ID {$idBahan} tidak ditemukan. Stok tidak diubah.");
            }
        }

        foreach ($kebutuhan as $idBahan => $jumlah) {
            $bahan = $bahans->get($idBahan);
            $bahan->stok = round((float) $bahan->stok + $jumlah, 2);
            $bahan->save();
        }
    }
}
