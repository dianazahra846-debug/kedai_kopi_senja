<?php

namespace App\Http\Controllers\Manajer;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\StokMasuk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StokMasukController extends Controller
{
    public function index()
    {
        $bahans = Bahan::orderBy('nama_bahan')->get();
        $riwayats = StokMasuk::with('bahan')->orderByDesc('tanggal')->orderByDesc('id_stok_masuk')->get();

        return view('manajer.stok-masuk.index', compact('bahans', 'riwayats'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'id_bahan' => 'required|exists:bahans,id_bahan',
            'jumlah' => 'required|numeric|min:0.01',
            'harga_satuan_beli' => 'required|numeric|min:0',
            'catatan' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request) {
            $hargaSatuanBeli = (float) $request->harga_satuan_beli;
            StokMasuk::create([
                'id_bahan' => $request->id_bahan,
                'id_user' => Auth::id(),
                'tanggal' => $request->tanggal,
                'jumlah' => $request->jumlah,
                'harga_satuan_beli' => $hargaSatuanBeli,
                'total_pengeluaran' => $hargaSatuanBeli === null
                    ? 0
                    : round($hargaSatuanBeli * (float) $request->jumlah, 2),
                'catatan' => $request->catatan,
            ]);

            // Tambahkan stok bahan
            $bahan = Bahan::lockForUpdate()->findOrFail($request->id_bahan);
            $bahan->increment('stok', $request->jumlah);
        });

        return back()->with('success', 'Pembelian berhasil dicatat dan stok bahan bertambah.');
    }
}