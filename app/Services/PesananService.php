<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\DetailPesananBahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class PesananService
{
    public function buatPesanan(
        User $user,
        int $noMeja,
        string $metodeBayar,
        array $items
    ): Pesanan {
        return DB::transaction(function () use ($user, $noMeja, $metodeBayar, $items) {
            if ($user->role === 'Pelanggan') {
                $user = User::whereKey($user->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($user->pesanans()->where('status', 'Baru')->exists()) {
                    throw new Exception('Anda masih memiliki pesanan berstatus Baru. Tunggu kasir memproses pesanan tersebut sebelum memesan lagi.');
                }
            }

            $items = collect($items)->map(fn (array $item) => [
                'id_menu' => (int) ($item['id_menu'] ?? 0),
                'jumlah' => (int) ($item['jumlah'] ?? 0),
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

                if (! $menu || ! $menu->is_aktif) {
                    throw new Exception('Menu yang dipilih tidak tersedia.');
                }
            }

            $reseps = Resep::whereIn('id_menu', $menuIds)
                ->with('bahan')
                ->orderBy('id_resep')
                ->lockForUpdate()
                ->get()
                ->groupBy('id_menu');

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
                        + (float) $resep->takaran * $item['jumlah'];
                }
            }

            $bahans = Bahan::whereIn('id_bahan', array_keys($kebutuhanBahan))
                ->orderBy('id_bahan')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_bahan');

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

            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += (float) $menus->get($item['id_menu'])->harga_jual * $item['jumlah'];
            }
            $subtotal = round($subtotal, 2);
            $service = round($subtotal * 0.05, 2);
            $pajak = round(($subtotal + $service) * 0.10, 2);

            $pesanan = Pesanan::create([
                'id_user' => $user->id_user,
                'no_meja' => $noMeja,
                'metode_bayar' => $metodeBayar,
                'status' => 'Baru',
                'subtotal' => $subtotal,
                'service' => $service,
                'pajak' => $pajak,
                'total' => $subtotal + $service + $pajak,
            ]);

            foreach ($items as $item) {
                $harga = (float) $menus->get($item['id_menu'])->harga_jual;

                $detail = DetailPesanan::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'id_menu' => $item['id_menu'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $harga,
                    'subtotal_item' => round($harga * $item['jumlah'], 2),
                ]);

                foreach ($reseps->get($item['id_menu']) as $resep) {
                    DetailPesananBahan::create([
                        'id_detail' => $detail->id_detail,
                        'id_bahan' => $resep->bahan->id_bahan,
                        'nama_bahan' => $resep->bahan->nama_bahan,
                        'satuan_dasar' => $resep->bahan->satuan_dasar,
                        'jumlah_dipakai' => round((float) $resep->takaran * $item['jumlah'], 2),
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

    public function updatePesanan(
        Pesanan $pesanan,
        int $noMeja,
        string $metodeBayar,
        array $items
    ): Pesanan {
        return DB::transaction(function () use ($pesanan, $noMeja, $metodeBayar, $items) {
            $pesanan = Pesanan::where('id_pesanan', $pesanan->id_pesanan)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($pesanan->status, ['Baru', 'Diproses'], true)) {
                throw new Exception('Hanya pesanan Baru atau Diproses yang dapat diedit.');
            }

            $detailLama = $pesanan->detailPesanans()->get();
            $menuLamaIds = $detailLama->pluck('id_menu')->map(static fn ($id): int => (int) $id)->all();
            $stokLama = $this->getKebutuhanStok($pesanan, false);
            $this->kembalikanStok($stokLama);

            $items = collect($items)->map(fn (array $item) => [
                'id_menu' => (int) ($item['id_menu'] ?? 0),
                'jumlah' => (int) ($item['jumlah'] ?? 0),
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

            $reseps = Resep::whereIn('id_menu', $menuIds)
                ->with('bahan')
                ->orderBy('id_resep')
                ->lockForUpdate()
                ->get()
                ->groupBy('id_menu');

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
                        + (float) $resep->takaran * $item['jumlah'];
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

            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += (float) $menus->get($item['id_menu'])->harga_jual * $item['jumlah'];
            }
            $subtotal = round($subtotal, 2);
            $service = round($subtotal * 0.05, 2);
            $pajak = round(($subtotal + $service) * 0.10, 2);

            $pesanan->update([
                'no_meja' => $noMeja,
                'metode_bayar' => $metodeBayar,
                'subtotal' => $subtotal,
                'service' => $service,
                'pajak' => $pajak,
                'total' => $subtotal + $service + $pajak,
            ]);

            $pesanan->detailPesanans()->delete();

            foreach ($items as $item) {
                $harga = (float) $menus->get($item['id_menu'])->harga_jual;
                $detail = DetailPesanan::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'id_menu' => $item['id_menu'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $harga,
                    'subtotal_item' => round($harga * $item['jumlah'], 2),
                ]);

                foreach ($reseps->get($item['id_menu']) as $resep) {
                    DetailPesananBahan::create([
                        'id_detail' => $detail->id_detail,
                        'id_bahan' => $resep->bahan->id_bahan,
                        'nama_bahan' => $resep->bahan->nama_bahan,
                        'satuan_dasar' => $resep->bahan->satuan_dasar,
                        'jumlah_dipakai' => round((float) $resep->takaran * $item['jumlah'], 2),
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

            $this->kembalikanStok($this->getKebutuhanStok($pesananTerkunci, true));

            $pesananTerkunci->update(['status' => 'Dibatalkan']);

            return $pesananTerkunci->load('detailPesanans.menu');
        }, 3);
    }

    private function getKebutuhanStok(Pesanan $pesanan, bool $allowRecipeFallback): array
    {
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

                $kebutuhan[$resep->id_bahan] = ($kebutuhan[$resep->id_bahan] ?? 0)
                    + (float) $resep->takaran * (int) $detail->jumlah;
            }
        }

        return $kebutuhan;
    }

    private function kembalikanStok(array $kebutuhan): void
    {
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
