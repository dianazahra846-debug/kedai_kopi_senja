<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // --- LOGIN STAF (KASIR & MANAJER) ---
    public function showLoginStaf()
    {
        return view('auth.login-staf');
    }

    public function loginStaf(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // Pastikan hanya Kasir atau Manajer yang bisa login di form staf
        $user = User::where('username', $credentials['username'])
            ->whereIn('role', ['Kasir', 'Manajer'])
            ->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            Auth::login($user);
            $request->session()->regenerate();

            // Arahkan sesuai role (Wireframe K02 & M02)
            return $user->role === 'Manajer'
                ? redirect()->route('manajer.bahan.index')
                : redirect()->route('kasir.pesanan.create');
        }

        return back()->withErrors(['username' => 'Username atau password salah'])->onlyInput('username');
    }

    // --- LOGIN & REGISTER PELANGGAN ---
    public function showLoginPelanggan()
    {
        return view('auth.login-pelanggan');
    }

    public function loginPelanggan(Request $request)
    {
        $credentials = $request->validate([
            'no_hp' => ['required', 'string', 'regex:/\A[0-9]{10,15}\z/'],
            'password' => 'required|string',
        ], [
            'no_hp.regex' => 'Nomor HP harus terdiri dari 10 sampai 15 digit angka tanpa spasi atau tanda baca',
        ]);

        $user = User::where('no_hp', $credentials['no_hp'])
            ->where('role', 'Pelanggan')
            ->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            Auth::login($user);
            $request->session()->regenerate();

            if ($user->wajib_ganti_password) {
                return redirect()->route('pelanggan.ganti-password');
            }

            return redirect()->route('pelanggan.menu');
        }

        return back()->withErrors(['no_hp' => 'Nomor HP atau password salah'])->onlyInput('no_hp');
    }

    public function showRegisterPelanggan()
    {
        return view('auth.register-pelanggan');
    }

    public function registerPelanggan(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'no_hp' => ['required', 'string', 'regex:/\A[0-9]{10,15}\z/', 'unique:users,no_hp'],
            'password' => 'required|string|min:8|confirmed',
        ], [
            'no_hp.unique' => 'Nomor HP sudah terdaftar',
            'no_hp.regex' => 'Nomor HP harus terdiri dari 10 sampai 15 digit angka tanpa spasi atau tanda baca',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sama',
        ]);

        $user = User::create([
            'nama' => $validated['nama'],
            'no_hp' => $validated['no_hp'],
            'password' => Hash::make($validated['password']),
            'role' => 'Pelanggan',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('pelanggan.menu');
    }

    // --- GANTI PASSWORD (SEMUA ROLE) ---
    public function updatePassword(Request $request)
    {
        $request->validate([
            'password_lama' => 'required',
            'password_baru' => 'required|string|min:8|confirmed',
        ], [
            'password_baru.min' => 'Password minimal 8 karakter',
            'password_baru.confirmed' => 'Konfirmasi password tidak sama',
        ]);

        $user = Auth::user();

        if (! Hash::check($request->password_lama, $user->password)) {
            return back()->withErrors(['password_lama' => 'Password lama salah']);
        }

        $user->update([
            'password' => Hash::make($request->password_baru),
            'wajib_ganti_password' => false,
        ]);

        if ($user->role === 'Pelanggan') {
            return redirect()->route('pelanggan.menu')->with('success', 'Password berhasil diperbarui.');
        }

        return back()->with('success', 'Password berhasil diperbarui.');
    }

    public function logout(Request $request)
    {
        $role = Auth::user()->role ?? 'Pelanggan';
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $role === 'Pelanggan'
            ? redirect()->route('pelanggan.login')
            : redirect()->route('login');
    }
}
