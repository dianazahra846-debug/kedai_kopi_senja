<?php

namespace App\Http\Controllers\Manajer;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class BahanController extends Controller
{
    // Menampilkan katalog bahan dan daftar bahan yang stoknya di bawah batas minimum.
    public function index(Request $request)
    {
        $query = Bahan::query();
        if ($request->filled('cari')) {
            $query->where('nama_bahan', 'like', '%'.$request->cari.'%');
        }
        $bahans = $query->orderBy('nama_bahan')->get();
        $bahanMenipis = $bahans->filter(
            static fn (Bahan $bahan): bool => (float) $bahan->stok < (float) $bahan->batas_minimum
        );

        return view('manajer.bahan.index', compact('bahans', 'bahanMenipis'));
    }

    public function store(Request $request)
    {
        // Bahan baru dimulai dari stok nol; stok bertambah melalui transaksi stok masuk.
        $request->validate([
            'nama_bahan' => 'required|string|max:100',
            'satuan_dasar' => 'required|in:g,ml,pcs',
            'batas_minimum' => 'required|numeric|min:0',
        ]);
        $namaBersih = trim($request->nama_bahan);

        // Validasi nama ganda (besar/kecil & spasi dianggap sama - Wireframe M03)
        $sudahAda = Bahan::whereRaw('LOWER(TRIM(nama_bahan)) = ?', [strtolower($namaBersih)])->exists();
        if ($sudahAda) {
            return back()->withErrors(['nama_bahan' => 'Nama bahan sudah ada (besar/kecil dan spasi dianggap sama)'])->withInput();
        }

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
        // Validasi perubahan dan cegah satuan berubah jika bahan sudah memiliki stok/resep.
        $bahan = Bahan::findOrFail($id);
        $validated = $request->validate([
            'nama_bahan' => 'required|string|max:100',
            'satuan_dasar' => 'required|in:g,ml,pcs',
            'stok' => 'required|numeric|min:0',
            'batas_minimum' => 'required|numeric|min:0',
        ]);
        $namaBersih = trim($request->nama_bahan);

        $sudahAda = Bahan::whereRaw('LOWER(TRIM(nama_bahan)) = ?', [strtolower($namaBersih)])
            ->where('id_bahan', '!=', $id)
            ->exists();

        if ($sudahAda) {
            return back()->withErrors(['nama_bahan' => 'Nama bahan sudah digunakan.']);
        }

        if ($request->satuan_dasar !== $bahan->satuan_dasar
            && ((float) $bahan->stok > 0 || $bahan->reseps()->exists())) {
            return back()->withErrors([
                'satuan_dasar' => 'Satuan tidak dapat diubah saat bahan memiliki stok atau sudah digunakan pada resep.',
            ]);
        }

        $bahan->update([
            'nama_bahan' => $namaBersih,
            'satuan_dasar' => $request->satuan_dasar,
            'stok' => $validated['stok'],
            'batas_minimum' => $validated['batas_minimum'],
        ]);

        return back()->with('success', 'Data bahan berhasil diubah.');
    }

    public function destroy(int $id): RedirectResponse
    {
        // Pertahankan data yang masih memiliki stok, resep, atau riwayat transaksi.
        $bahan = Bahan::findOrFail($id);

        if ((float) $bahan->stok > 0) {
            return back()->withErrors([
                'bahan' => 'Bahan masih memiliki stok. Habiskan atau sesuaikan stok sebelum menghapusnya.',
            ]);
        }

        if ($bahan->reseps()->exists()
            || $bahan->stokMasuks()->exists()
            || $bahan->penyesuaianStoks()->exists()) {
            return back()->withErrors([
                'bahan' => 'Bahan masih dipakai dalam resep atau memiliki riwayat stok, sehingga tidak dapat dihapus.',
            ]);
        }

        $bahan->delete();

        return back()->with('success', 'Bahan berhasil dihapus.');
    }

    // Menampilkan harga bahan lokal dan waktu sinkronisasi supplier terakhir.
    public function hargaSupplier()
    {
        $bahans = Bahan::orderBy('nama_bahan')->get();
        $terakhirUpdate = Bahan::max('harga_diperbarui_pada');

        return view('manajer.bahan.harga-supplier', compact('bahans', 'terakhirUpdate'));
    }

    public function sinkronHarga()
    {
        // Baca alamat API dan kunci dari konfigurasi; kegagalan tidak menghapus harga lokal.
        $url = config('services.supplier.url');
        $key = config('services.supplier.key');
        if (! is_string($url) || trim($url) === '' || ! is_string($key) || trim($key) === '') {
            return $this->supplierFallback('URL atau API key Supplier belum dikonfigurasi.');
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->withHeaders(['X-API-Key' => $key])
                ->get(rtrim($url, '/').'/harga-bahan');
        } catch (ConnectionException) {
            return $this->supplierFallback('Layanan Supplier tidak dapat dihubungi.');
        }

        if (! $response->successful()) {
            return $this->supplierFallback('Supplier merespons dengan HTTP '.$response->status().'.');
        }

        $payload = $response->json();
        $validator = Validator::make(is_array($payload) ? $payload : [], [
            'diperbarui' => ['required', 'date_format:Y-m-d'],
            'data' => ['required', 'array', 'min:1'],
            'data.*.kode' => ['required', 'string', 'max:20'],
            'data.*.nama' => ['required', 'string', 'max:255'],
            'data.*.satuan_dasar' => ['required', 'in:g,ml,pcs'],
            'data.*.harga_per_satuan' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);
        if ($validator->fails()) {
            return $this->supplierFallback('Respons Supplier tidak valid.');
        }

        $dataSupplier = $validator->validated();
        $hargaBahan = [];
        // Kode adalah identitas utama; pencocokan nama mempertahankan dukungan katalog lama.
        foreach ($dataSupplier['data'] as $item) {
            $bahan = Bahan::where('kode_bahan', $item['kode'])->first()
                ?? Bahan::whereRaw('LOWER(TRIM(nama_bahan)) = ?', [
                    mb_strtolower(trim($item['nama'])),
                ])->first();

            if ($bahan && $bahan->satuan_dasar === $item['satuan_dasar']) {
                $hargaBahan[$bahan->id_bahan] = (float) $item['harga_per_satuan'];
            }
        }

        if ($hargaBahan === []) {
            return $this->supplierFallback('Tidak ada harga Supplier yang cocok dengan katalog lokal.');
        }

        $tanggalPembaruan = Carbon::createFromFormat('!Y-m-d', $dataSupplier['diperbarui']);
        DB::transaction(function () use ($hargaBahan, $tanggalPembaruan): void {
            foreach ($hargaBahan as $idBahan => $harga) {
                Bahan::where('id_bahan', $idBahan)->update([
                    'harga_per_satuan' => $harga,
                    'harga_diperbarui_pada' => $tanggalPembaruan,
                ]);
            }
        });

        return back()->with('success', 'Harga Supplier berhasil diperbarui pada '.$tanggalPembaruan->format('d M Y').'.');
    }

    // Menjelaskan kegagalan supplier sambil mempertahankan harga terakhir yang tersimpan.
    private function supplierFallback(string $reason): RedirectResponse
    {
        $terakhir = Bahan::max('harga_diperbarui_pada');
        $infoWaktu = $terakhir
            ? Carbon::parse($terakhir)->format('d M Y')
            : 'belum pernah diperbarui';

        return back()->with(
            'warning',
            "{$reason} Memakai harga terakhir yang tersimpan (diperbarui {$infoWaktu})."
        );
    }
}
