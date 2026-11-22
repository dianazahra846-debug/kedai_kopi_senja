<?php

namespace App\Http\Controllers\Manajer;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    // Merangkum jumlah item dan pendapatan per menu pada rentang tanggal yang diminta.
    public function penjualan(Request $request)
    {
        $request->validate([
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
        ]);
        $dari = $request->get('dari', now()->startOfMonth()->toDateString());
        $sampai = $request->get('sampai', now()->toDateString());

        // Pesanan batal dikecualikan agar tidak masuk ke ringkasan penjualan.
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

    public function jamRamai(Request $request)
    {
        $dari = $request->input('dari') ?: now()->toDateString();
        $sampai = $request->input('sampai') ?: $dari;
        $request->merge(['dari' => $dari, 'sampai' => $sampai]);
        $validated = $request->validate([
            'dari' => 'required|date_format:Y-m-d',
            'sampai' => 'required|date_format:Y-m-d|after_or_equal:dari',
        ]);

        // Sesuaikan ekstraksi jam dengan database utama dan SQLite pada test.
        $jamExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', created_at) AS INTEGER)"
            : 'HOUR(created_at)';

        // Pesanan batal dikecualikan agar laporan konsisten dengan laporan penjualan.
        $jumlahPerJam = DB::table('pesanans')
            ->selectRaw("{$jamExpression} as jam, COUNT(*) as jumlah_pesanan")
            ->where('status', '!=', 'Dibatalkan')
            ->whereBetween(DB::raw('DATE(created_at)'), [$validated['dari'], $validated['sampai']])
            ->groupBy('jam')
            ->orderBy('jam')
            ->get()
            ->keyBy('jam');

        // Lengkapi jam tanpa pesanan dengan angka nol agar tabel selalu memuat 24 jam.
        $laporans = collect(range(0, 23))->map(function (int $jam) use ($jumlahPerJam): object {
            return (object) [
                'jam' => $jam,
                'jumlah_pesanan' => (int) ($jumlahPerJam->get($jam)->jumlah_pesanan ?? 0),
            ];
        });
        $dari = $validated['dari'];
        $sampai = $validated['sampai'];

        return view('manajer.laporan.jam-ramai', compact('laporans', 'dari', 'sampai'));
    }

    // Menampilkan bahan yang stoknya kurang dari batas minimum yang tercatat.
    public function bahanMenipis()
    {
        $totalBahan = Bahan::count();
        $bahanMenipis = Bahan::whereColumn('stok', '<', 'batas_minimum')->orderBy('nama_bahan')->get();

        return view('manajer.laporan.bahan-menipis', compact('bahanMenipis', 'totalBahan'));
    }

    // Memuat resep dan harga bahan agar halaman dapat menghitung margin tiap menu.
    public function margin()
    {
        $menus = Menu::with('reseps.bahan')->has('reseps')->orderBy('nama_menu')->get();
        $terakhirUpdate = Bahan::max('harga_diperbarui_pada');

        return view('manajer.laporan.margin', compact('menus', 'terakhirUpdate'));
    }
}
