<?php

namespace App\Http\Controllers\Manajer;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\PenyesuaianStok;
use App\Models\StokMasuk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StokMasukController extends Controller
{
    // Menyiapkan katalog bahan serta riwayat pembelian dan penyesuaian stok.
    public function index()
    {
        $bahans = Bahan::orderBy('nama_bahan')->get();
        $riwayats = StokMasuk::with('bahan')->orderByDesc('tanggal')->orderByDesc('id_stok_masuk')->get();
        $penyesuaians = PenyesuaianStok::with(['bahan', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id_penyesuaian')
            ->get();

        return view('manajer.stok-masuk.index', compact('bahans', 'riwayats', 'penyesuaians'));
    }

    public function store(Request $request)
    {
        // Simpan biaya pembelian dan naikkan stok bersama-sama agar keduanya tetap selaras.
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
                'total_pengeluaran' => round($hargaSatuanBeli * (float) $request->jumlah, 2),
                'catatan' => $request->catatan,
            ]);

            // Kunci bahan sebelum menaikkan stok agar transaksi bersamaan tidak saling menimpa.
            $bahan = Bahan::lockForUpdate()->findOrFail($request->id_bahan);
            $bahan->increment('stok', $request->jumlah);
        });

        return back()->with('success', 'Pembelian berhasil dicatat dan stok bahan bertambah.');
    }

    public function storePenyesuaian(Request $request)
    {
        // Bahan rusak hanya mengurangi stok; opname dapat menambah atau menguranginya.
        $validated = $request->validate([
            'id_bahan' => 'required|exists:bahans,id_bahan',
            'jenis' => 'required|in:Rusak,Opname',
            'arah' => 'nullable|required_if:jenis,Opname|in:Tambah,Kurang',
            'jumlah' => 'required|numeric|gt:0',
            'alasan' => 'required|string|max:500',
        ]);

        if ($validated['jenis'] === 'Rusak' && ($validated['arah'] ?? 'Kurang') !== 'Kurang') {
            return back()
                ->withErrors(['arah' => 'Penyesuaian bahan rusak hanya dapat mengurangi stok.'])
                ->withInput();
        }

        $arah = $validated['jenis'] === 'Rusak' ? 'Kurang' : $validated['arah'];
        $perubahan = (float) $validated['jumlah'] * ($arah === 'Tambah' ? 1 : -1);

        // Catatan audit dan saldo baru disimpan atomik; stok tidak boleh menjadi negatif.
        DB::transaction(function () use ($validated, $perubahan): void {
            $bahan = Bahan::whereKey($validated['id_bahan'])->lockForUpdate()->firstOrFail();
            $stokBaru = round((float) $bahan->stok + $perubahan, 2);

            if ($stokBaru < 0) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$bahan->nama_bahan} tidak cukup untuk pengurangan tersebut.",
                ]);
            }

            PenyesuaianStok::create([
                'id_bahan' => $bahan->id_bahan,
                'id_user' => Auth::id(),
                'jenis' => $validated['jenis'],
                'perubahan' => $perubahan,
                'alasan' => $validated['alasan'],
            ]);

            $bahan->update(['stok' => $stokBaru]);
        });

        return back()->with('success', 'Penyesuaian stok berhasil dicatat dan stok bahan diperbarui.');
    }
}
