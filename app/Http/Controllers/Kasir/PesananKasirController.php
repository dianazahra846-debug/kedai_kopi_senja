<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\PesananService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PesananKasirController extends Controller
{
    /**
     * Halaman buat pesanan baru.
     */
    public function create(PesananService $pesananService)
    {
        // Tampilkan menu yang masih dapat diracik serta status promo saat halaman dimuat.
        $menus = Menu::with('reseps.bahan')
            ->orderBy('nama_menu')
            ->get()
            ->filter(fn (Menu $menu): bool => $menu->cekKetersediaan()['tersedia'])
            ->values();
        $promoAktif = $pesananService->isPromoHappyHour(now());

        return view('kasir.pesanan.create', compact('menus', 'promoAktif'));
    }

    /**
     * Menyimpan pesanan baru dari Kasir.
     */
    public function store(
        Request $request,
        PesananService $pesananService
    ) {
        // Validasi form; perhitungan harga dan stok tetap dilakukan service server.
        $validated = $request->validate([
            'no_meja' => 'required|integer|min:1|max:10',
            'metode_bayar' => 'required|in:Tunai,QRIS',
            'items' => 'required|array|min:1',
            'items.*.id_menu' => 'required|integer|min:1',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.ukuran' => 'nullable|in:Regular,Large',
        ]);

        try {
            $pesanan = $pesananService->buatPesanan(
                Auth::user(),
                (int) $validated['no_meja'],
                $validated['metode_bayar'],
                $validated['items']
            );

            return redirect()
                ->route('kasir.pesanan.show', $pesanan->id_pesanan)
                ->with(
                    'success',
                    "Pesanan #{$pesanan->id_pesanan} berhasil dibuat."
                );

        } catch (Exception $e) {
            return back()
                ->withErrors(['pesanan' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Daftar seluruh pesanan.
     */
    public function index(Request $request)
    {
        // Filter daftar berdasarkan status, tanggal, atau nomor pesanan/meja bila diisi.
        $query = Pesanan::with('user')
            ->orderByDesc('id_pesanan');

        if ($request->filled('status')) {
            $request->validate([
                'status' => 'in:Baru,Diproses,Selesai,Dibatalkan',
            ]);

            $query->where('status', $request->status);
        }

        if ($request->filled('tanggal')) {
            $request->validate([
                'tanggal' => 'date',
            ]);

            $query->whereDate('created_at', $request->tanggal);
        }

        if ($request->filled('cari')) {
            $cari = str_replace('#', '', $request->cari);

            $query->where(function ($q) use ($cari) {
                $q->where('id_pesanan', 'like', "%{$cari}%")
                    ->orWhere('no_meja', $cari);
            });
        }

        $pesanans = $query->paginate(10)->withQueryString();

        return view('kasir.pesanan.index', compact('pesanans'));
    }

    /**
     * Detail pesanan dan struk.
     */
    public function show($id)
    {
        // Muat pemilik dan menu sekaligus untuk menampilkan rincian/struk tanpa query berulang.
        $pesanan = Pesanan::with([
            'user',
            'detailPesanans.menu',
        ])->findOrFail($id);

        return view('kasir.pesanan.show', compact('pesanan'));
    }

    public function edit($id)
    {
        // Pesanan selesai atau dibatalkan tidak boleh diubah lagi.
        $pesanan = Pesanan::with('detailPesanans.menu')
            ->findOrFail($id);

        if (! in_array($pesanan->status, ['Baru', 'Diproses'], true)) {
            return redirect()
                ->route('kasir.pesanan.show', $pesanan->id_pesanan)
                ->withErrors(['pesanan' => 'Hanya pesanan Baru atau Diproses yang dapat diedit.']);
        }

        $menus = Menu::with('reseps.bahan')
            ->whereHas('reseps')
            ->orderBy('nama_menu')
            ->get()
            ->filter(fn (Menu $menu): bool => $menu->cekKetersediaan()['tersedia'])
            ->values();

        return view('kasir.pesanan.edit', compact('pesanan', 'menus'));
    }

    public function update(Request $request, $id, PesananService $pesananService)
    {
        // Gunakan validasi yang sama dengan form pesanan baru sebelum meminta service memperbarui.
        $validated = $request->validate([
            'no_meja' => 'required|integer|min:1|max:10',
            'metode_bayar' => 'required|in:Tunai,QRIS',
            'items' => 'required|array|min:1',
            'items.*.id_menu' => 'required|integer|min:1',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.ukuran' => 'nullable|in:Regular,Large',
        ]);

        $pesanan = Pesanan::findOrFail($id);

        try {
            $pesanan = $pesananService->updatePesanan(
                $pesanan,
                (int) $validated['no_meja'],
                $validated['metode_bayar'],
                $validated['items']
            );

            return redirect()
                ->route('kasir.pesanan.show', $pesanan->id_pesanan)
                ->with('success', "Pesanan {$pesanan->kode_pesanan} berhasil diperbarui.");
        } catch (Exception $e) {
            return back()
                ->withErrors(['pesanan' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Mengubah status secara berurutan:
     * Baru -> Diproses -> Selesai.
     */
    public function ubahStatus($id)
    {
        // Kunci baris pesanan dan izinkan hanya perpindahan Baru -> Diproses -> Selesai.
        $pesanan = DB::transaction(function () use ($id) {
            $pesanan = Pesanan::where(
                'id_pesanan',
                $id
            )->lockForUpdate()->firstOrFail();

            if ($pesanan->status === 'Baru') {
                $pesanan->status = 'Diproses';
            } elseif ($pesanan->status === 'Diproses') {
                $pesanan->status = 'Selesai';
            } else {
                return null;
            }

            $pesanan->save();

            return $pesanan;
        });

        if (! $pesanan) {
            return back()->withErrors([
                'status' => 'Status pesanan tidak dapat diubah lagi.',
            ]);
        }

        return back()->with(
            'success',
            "Status pesanan berhasil diubah menjadi {$pesanan->status}."
        );
    }

    /**
     * Membatalkan pesanan yang masih berstatus Baru.
     * Pengembalian stok ditangani oleh PesananService.
     */
    public function batalkan(
        $id,
        PesananService $pesananService
    ) {
        // Service memvalidasi status dan mengembalikan stok dalam transaksi yang aman.
        $pesanan = Pesanan::findOrFail($id);

        try {
            $pesananService->batalkanPesanan($pesanan);

            return back()->with(
                'success',
                'Pesanan berhasil dibatalkan dan stok bahan dikembalikan.'
            );

        } catch (Exception $e) {
            return back()->withErrors([
                'status' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Daftar menu read-only untuk Kasir.
     */
    public function daftarMenu(Request $request)
    {
        // Halaman katalog Kasir dapat dicari, tetapi tidak mengubah data menu.
        $query = Menu::with('reseps.bahan');

        if ($request->filled('cari')) {
            $query->where('nama_menu', 'like', '%'.$request->input('cari').'%');
        }

        $menus = $query->orderBy('nama_menu')->get();

        return view('kasir.menu.index', compact('menus'));
    }
}
