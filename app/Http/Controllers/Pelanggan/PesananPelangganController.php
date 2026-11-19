<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\PesananService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PesananPelangganController extends Controller
{
    public function menu()
    {
        $menus = Menu::with('reseps.bahan')->where('is_aktif', true)->orderBy('nama_menu')->get();
        $pesananAktif = Auth::user()->pesanans()
            ->where('status', 'Baru')
            ->latest('id_pesanan')
            ->first();

        return view('pelanggan.menu', compact('menus', 'pesananAktif'));
    }

    public function store(Request $request, PesananService $pesananService)
    {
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

            return redirect()->route('pelanggan.pesanan.show', $pesanan->id_pesanan)
                ->with('success', 'Pesanan berhasil dibuat!');
        } catch (Exception $e) {
            return back()->withErrors(['pesanan' => $e->getMessage()])->withInput();
        }
    }

    public function index()
    {
        // Hanya menampilkan pesanan milik pelanggan yang sedang login (Wireframe P12)
        $pesanans = Pesanan::where('id_user', Auth::id())
            ->orderByDesc('id_pesanan')
            ->get();

        return view('pelanggan.pesanan.index', compact('pesanans'));
    }

    public function show($id)
    {
        $pesanan = Pesanan::with('detailPesanans.menu')
            ->where('id_user', Auth::id())
            ->findOrFail($id);

        return view('pelanggan.pesanan.show', compact('pesanan'));
    }
}
