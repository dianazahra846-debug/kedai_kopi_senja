<?php

namespace App\Http\Controllers\Manajer;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    // Menampilkan katalog menu beserta jumlah resep dan informasi bahan resep.
    public function index(Request $request)
    {
        $query = Menu::with(['reseps.bahan'])->withCount('reseps');
        if ($request->filled('cari')) {
            $query->where('nama_menu', 'like', '%'.$request->cari.'%');
        }
        $menus = $query->orderBy('nama_menu')->get();

        return view('manajer.menu.index', compact('menus'));
    }

    public function store(Request $request)
    {
        // Menu baru diarahkan ke pengaturan resep agar bahan pembuatannya bisa ditentukan.
        $request->validate([
            'nama_menu' => 'required|string|max:100',
            'kategori' => 'required|string|max:50',
            'harga_jual' => 'required|numeric|min:0',
            'is_aktif' => 'required|boolean',
        ]);

        $menu = Menu::create($request->only('nama_menu', 'kategori', 'harga_jual', 'is_aktif'));

        return redirect()
            ->route('manajer.resep.index', ['id_menu' => $menu->id_menu])
            ->with('success', 'Menu baru berhasil ditambahkan. Tambahkan bahan resep untuk menu ini.');
    }

    public function update(Request $request, $id)
    {
        // Harga menu baru berlaku untuk transaksi berikutnya; detail lama menyimpan harga saat transaksi.
        $menu = Menu::findOrFail($id);

        $request->validate([
            'nama_menu' => 'required|string|max:100',
            'kategori' => 'required|string|max:50',
            'harga_jual' => 'required|numeric|min:0',
            'is_aktif' => 'required|boolean',
        ]);

        $menu->update($request->only('nama_menu', 'kategori', 'harga_jual', 'is_aktif'));

        return back()->with('success', 'Menu berhasil diperbarui.');
    }

    public function toggleStatus($id)
    {
        // Membalik status aktif tanpa menghapus menu atau riwayat transaksinya.
        $menu = Menu::findOrFail($id);
        $menu->update(['is_aktif' => ! $menu->is_aktif]);

        return back()->with('success', 'Status menu berhasil diubah.');
    }
}
