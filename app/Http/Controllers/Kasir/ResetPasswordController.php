<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    // Menampilkan form pencarian; hasilnya hanya boleh akun dengan peran Pelanggan.
    public function index(Request $request)
    {
        $pelanggan = null;
        if ($request->filled('no_hp')) {
            //Hanya mencari akun dengan role pelanggan(Staf akan ditolak di sisi server)
            $pelanggan = User::where('no_hp', $request->no_hp)
            ->where('role', 'Pelanggan')
            ->first();
        if (!$pelanggan) {
            return back()->withErrors(['no_hp' => 'Pelanggan tidak ditemukan']) ->withInput();
        }
        }

        return view('kasir.menu.reset-password', compact('pelanggan'));
    }

    public function reset(Request $request, $id)
    {
        // Buat sandi sementara, simpan hash-nya, lalu wajibkan penggantian saat pelanggan masuk.
        $pelanggan = User::where('id_user', $id)->where('role', 'Pelanggan')->firstOrFail();

        //Buat password sementara 8 karakter acak
        $passwordSementara = Str::random(8);

        $pelanggan->update([
            'password' => Hash::make($passwordSementara),
            'wajib_ganti_password' => true,
        ]);

        return redirect()->route('kasir.reset-password')
        ->with('password_sementara',
        $passwordSementara)
        ->with('no_hp_reset', $pelanggan->no_hp);
    }
}
