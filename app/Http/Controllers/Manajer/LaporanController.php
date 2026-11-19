<?php

namespace App\Http\Controllers\Manajer;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    // Laporan 1: Penjualan per Menu (Wireframe M09)
    public function penjualan(Request $request)
    {
        $request->validate([
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
        ]);
        $dari = $request->get('dari', now()->startOfMonth()->toDateString());
        $sampai = $request->get('sampai', now()->toDateString());

        // Pesanan berstatus Dibatalkan tidak dihitung
        $laporans = DB::table('detail_pesanans')
            ->join('pesanans', 'detail_pesanans.id_pesanan', '=', 'pesanans.id_pesanan')
            ->join('menus', 'detail_pesanans.id_menu', '=', 'menus.id_menu')
            ->where('pesanans.status', '!=', 'Dibatalkan')
            ->whereBetween(DB::raw('DATE(pesanans.created_at)'), [$dari, $sampai])
            ->select(
                'menus.nama_menu',
                'menus.kategori',
                DB::raw('SUM(detail_pesanans.jumlah) as total_terjual'),
                DB::raw('SUM(detail_pesanans.subtotal_item - detail_pesanans.diskon_item) as total_pendapatan')
            )
            ->groupBy('menus.id_menu', 'menus.nama_menu', 'menus.kategori')
            ->orderByDesc('total_terjual')
            ->get();

        return view('manajer.laporan.penjualan', compact('laporans', 'dari', 'sampai'));
    }

    // Laporan 2: Bahan Menipis (Wireframe M10)
    public function bahanMenipis()
    {
        $totalBahan = Bahan::count();
        $bahanMenipis = Bahan::whereColumn('stok', '<', 'batas_minimum')->orderBy('nama_bahan')->get();

        return view('manajer.laporan.bahan-menipis', compact('bahanMenipis', 'totalBahan'));
    }

    // Laporan 3: Margin per Menu (Wireframe M11)
    public function margin()
    {
        $menus = Menu::with('reseps.bahan')->has('reseps')->orderBy('nama_menu')->get();
        $terakhirUpdate = Bahan::max('harga_diperbarui_pada');

        return view('manajer.laporan.margin', compact('menus', 'terakhirUpdate'));
    }
}
