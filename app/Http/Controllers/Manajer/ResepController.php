<?php

namespace App\Http\Controllers\Manajer;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Http\Request;

class ResepController extends Controller
{
    // Menampilkan resep untuk menu terpilih dan seluruh pilihan bahan yang tersedia.
    public function index(Request $request)
    {
        $menus = Menu::orderBy('nama_menu')->get();
        $selectedMenuId = $request->get('id_menu', $menus->first()->id_menu ?? null);
        $selectedMenu = $selectedMenuId ? Menu::with('reseps.bahan')->find($selectedMenuId) : null;
        $bahans = Bahan::orderBy('nama_bahan')->get();

        return view('manajer.resep.index', compact('menus', 'selectedMenu', 'bahans'));
    }

    public function store(Request $request)
    {
        // Pastikan menu dan bahan ada, serta takaran lebih dari nol sebelum membuat baris resep.
        $request->validate([
            'id_menu' => 'required|exists:menus,id_menu',
            'id_bahan' => 'required|exists:bahans,id_bahan',
            'takaran' => 'required|numeric|min:0.01',
        ]);

        // Satu bahan hanya boleh sekali pada satu menu agar kebutuhan stok tidak terduplikasi.
        $cek = Resep::where('id_menu', $request->id_menu)
            ->where('id_bahan', $request->id_bahan)
            ->exists();

        if ($cek) {
            return back()->withErrors(['id_bahan' => 'Bahan tersebut sudah ada di dalam resep menu ini.']);
        }

        Resep::create($request->only('id_menu', 'id_bahan', 'takaran'));

        return back()->with('success', 'Bahan berhasil ditambahkan ke resep.');
    }

    public function update(Request $request, $id)
    {
        // Hanya mengubah takaran bahan pada resep yang sudah ada.
        $resep = Resep::findOrFail($id);
        $request->validate(['takaran' => 'required|numeric|min:0.01']);
        $resep->update(['takaran' => $request->takaran]);

        return back()->with('success', 'Takaran resep diperbarui.');
    }

    public function destroy($id)
    {
        // Menghapus hubungan bahan dengan resep, bukan menghapus data bahan itu sendiri.
        Resep::findOrFail($id)->delete();

        return back()->with('success', 'Bahan dihapus dari resep.');
    }
}
