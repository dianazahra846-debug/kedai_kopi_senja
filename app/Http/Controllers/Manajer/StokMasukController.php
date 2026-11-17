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
        ]);

        DB::transaction(function () use ($request) {
            StokMasuk::create([
                'id_bahan' => $request->id_bahan,
                'id_user' => Auth::id(),
                'tanggal' => $request->tanggal,
                'jumlah' => $request->jumlah,
            ]);

            // Tambahkan stok bahan
            $bahan = Bahan::lockForUpdate()->findOrFail($request->id_bahan);
            $bahan->increment('stok', $request->jumlah);
        });

        return back()->with('success', 'Stok masuk berhasil dicatat dan stok bahan bertambah.');
    }
}