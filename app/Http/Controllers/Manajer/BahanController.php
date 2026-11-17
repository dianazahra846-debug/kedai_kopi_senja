<?php

namespace App\Http\Controllers\Manajer;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BahanController extends Controller
{
    public function index(Request $request)
    {
        $query = Bahan::query();
        if ($request->filled('cari')) {
            $query->where('nama_bahan', 'like', '%' . $request->cari . '%');
        }
        $bahans = $query->orderBy('nama_bahan')->get();

        return view('manajer.bahan.index', compact('bahans'));
    }

    public function store(Request $request)
    {
        $namaBersih = trim($request->nama_bahan);

        // Validasi nama ganda (besar/kecil & spasi dianggap sama - Wireframe M03)
        $sudahAda = Bahan::whereRaw('LOWER(TRIM(nama_bahan)) = ?', [strtolower($namaBersih)])->exists();
        if ($sudahAda) {
            return back()->withErrors(['nama_bahan' => 'Nama bahan sudah ada (besar/kecil dan spasi dianggap sama)'])->withInput();
        }

        $request->validate([
            'nama_bahan' => 'required|string|max:100',
            'satuan_dasar' => 'required|in:g,ml,pcs',
            'batas_minimum' => 'required|numeric|min:0',
        ]);

        Bahan::create([
            'nama_bahan' => $namaBersih,
            'satuan_dasar' => $request->satuan_dasar,
            'stok' => 0,
            'batas_minimum' => $request->batas_minimum,
        ]);

        return back()->with('success', 'Bahan berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $bahan = Bahan::findOrFail($id);
        $namaBersih = trim($request->nama_bahan);

        $sudahAda = Bahan::whereRaw('LOWER(TRIM(nama_bahan)) = ?', [strtolower($namaBersih)])
            ->where('id_bahan', '!=', $id)
            ->exists();

        if ($sudahAda) {
            return back()->withErrors(['nama_bahan' => 'Nama bahan sudah digunakan.']);
        }

        $request->validate([
            'nama_bahan' => 'required|string|max:100',
            'satuan_dasar' => 'required|in:g,ml,pcs',
            'batas_minimum' => 'required|numeric|min:0',
        ]);

        $bahan->update([
            'nama_bahan' => $namaBersih,
            'satuan_dasar' => $request->satuan_dasar,
            'batas_minimum' => $request->batas_minimum,
        ]);

        return back()->with('success', 'Data bahan berhasil diubah.');
    }

    // Halaman Harga Bahan & Sinkronisasi Supplier (Wireframe M08a & M08b)
    public function hargaSupplier()
    {
        $bahans = Bahan::orderBy('nama_bahan')->get();
        $terakhirUpdate = Bahan::max('harga_diperbarui_pada');

        return view('manajer.bahan.harga-supplier', compact('bahans', 'terakhirUpdate'));
    }

    public function sinkronHarga()
    {
        try {
            $response = Http::timeout(5)
                ->withHeaders(['X-API-KEY' => env('SUPPLIER_API_KEY')])
                ->get(env('SUPPLIER_API_URL'));

            if ($response->successful()) {
                $dataHarga = $response->json('data', []);
                $waktuSekarang = now();

                foreach ($dataHarga as $item) {
                    Bahan::where('nama_bahan', $item['nama_bahan'])->update([
                        'harga_per_satuan' => $item['harga_per_satuan'],
                        'harga_diperbarui_pada' => $waktuSekarang,
                    ]);
                }

                return back()->with('success', 'Harga berhasil diperbarui dari Supplier pada ' . $waktuSekarang->format('d M Y, H:i'));
            }

            throw new \Exception('API Key ditolak atau server bermasalah.');
        } catch (\Exception $e) {
            // Skenario Alternatif Wireframe M08b: Tetap pakai harga lokal terakhir
            $terakhir = Bahan::max('harga_diperbarui_pada');
            $infoWaktu = $terakhir ? \Carbon\Carbon::parse($terakhir)->format('d M Y, H:i') : 'belum pernah diperbarui';

            return back()->with('warning', "Layanan Supplier tidak dapat dihubungi / API key ditolak. Memakai harga terakhir yang tersimpan (diperbarui {$infoWaktu}).");
        }
    }
}