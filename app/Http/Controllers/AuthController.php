<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    // Nampilin form masuk staf, biar akun pelanggan nggak kepakai buat masuk ke area staf.
    public function showLoginStaf()
    {
        return view('auth.login-staf');
    }

    public function loginStaf(Request $request)
    {
        // Cek dulu datanya, terus cari cuma akun yang rolenya Kasir atau Manajer.
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // Di form ini yang boleh masuk cuma Kasir atau Manajer.
        $user = User::where('username', $credentials['username'])
            ->whereIn('role', ['Kasir', 'Manajer'])
            ->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            // Sesi dibikin baru setelah login supaya lebih aman dari pencurian sesi.
            Auth::login($user);
            $request->session()->regenerate();

            // Sesudah login, arahkan ke halaman awal sesuai peran pengguna.
            return $user->role === 'Manajer'
                ? redirect()->route('manajer.bahan.index')
                : redirect()->route('kasir.pesanan.create');
        }

        return back()->withErrors(['username' => 'Username atau password salah'])->onlyInput('username');
    }

    // Nampilin form masuk pelanggan yang dipakai juga sebagai halaman awal di APK.
    public function showLoginPelanggan()
    {
        return view('auth.login-pelanggan');
    }

    public function loginPelanggan(Request $request)
    {
        // Nomor HP harus 10-15 digit; yang boleh masuk di form ini cuma akun pelanggan.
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
                // Akun yang baru di-reset wajib ganti password sebelum boleh buka menu.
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

    public function registerPelanggan(Request $request): RedirectResponse
    {
        // Cek data pendaftarannya, lalu simpan password dalam bentuk hash supaya nggak tersimpan sebagai teks biasa.
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'no_hp' => ['required', 'string', 'regex:/\A[0-9]{10,15}\z/', 'unique:users,no_hp'],
            'email' => ['nullable', 'email:rfc', 'max:254', 'unique:users,email'],
            'password' => 'required|string|min:8|confirmed',
        ], [
            'no_hp.unique' => 'Nomor HP sudah terdaftar',
            'no_hp.regex' => 'Nomor HP harus terdiri dari 10 sampai 15 digit angka tanpa spasi atau tanda baca',
            'email.unique' => 'Email sudah digunakan akun lain',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sama',
        ]);

        $user = User::create([
            'nama' => $validated['nama'],
            'no_hp' => $validated['no_hp'],
            'email' => isset($validated['email']) ? Str::lower($validated['email']) : null,
            'password' => Hash::make($validated['password']),
            'role' => 'Pelanggan',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->email !== null) {
            $user->sendEmailVerificationNotification();

            return redirect()
                ->route('pelanggan.menu')
                ->with('success', 'Akun dibuat. Verifikasi email dari kotak masuk lokal sebelum meminta reset password.');
        }

        return redirect()->route('pelanggan.menu');
    }

    public function updateCustomerEmail(Request $request): RedirectResponse
    {
        $customer = User::whereKey(Auth::id())
            ->where('role', 'Pelanggan')
            ->firstOrFail();

        $validated = $request->validate([
            'email' => [
                'nullable',
                'email:rfc',
                'max:254',
                Rule::unique('users', 'email')->ignore($customer->id_user, 'id_user'),
            ],
        ], [
            'email.unique' => 'Email sudah digunakan akun lain',
        ]);

        $email = isset($validated['email']) ? Str::lower($validated['email']) : null;

        if ($customer->email !== $email) {
            Password::deleteToken($customer);
            $customer->forceFill([
                'email' => $email,
                'email_verified_at' => null,
            ])->save();
        }

        if ($email === null) {
            return back()->with('success', 'Email dihapus. Akun tetap dapat masuk dengan nomor HP.');
        }

        if (! $customer->hasVerifiedEmail()) {
            $customer->sendEmailVerificationNotification();

            return back()->with('success', 'Tautan verifikasi email dikirim. Verifikasi diperlukan untuk reset password.');
        }

        return back()->with('success', 'Email akun berhasil diperbarui.');
    }

    public function showPasswordRequest(): View
    {
        return view('auth.forgot-password');
    }

    public function sendPasswordResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
        ]);
        $email = Str::lower($validated['email']);

        $customer = User::where('email', $email)
            ->where('role', 'Pelanggan')
            ->whereNotNull('email_verified_at')
            ->first();

        if ($customer !== null) {
            Password::sendResetLink(['email' => $customer->email]);
        }

        return back()->with(
            'status',
            'Jika email pelanggan terdaftar dan terverifikasi, tautan reset akan dikirim.',
        );
    }

    public function showResetPasswordForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sama',
        ]);
        $email = Str::lower($validated['email']);

        $customer = User::where('email', $email)
            ->where('role', 'Pelanggan')
            ->whereNotNull('email_verified_at')
            ->first();

        if ($customer === null) {
            return back()->withErrors(['email' => 'Tautan reset tidak valid atau kedaluwarsa.']);
        }

        $status = Password::reset(
            [
                ...$validated,
                'email' => $customer->email,
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                    'wajib_ganti_password' => false,
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status === Password::PasswordReset) {
            return redirect()
                ->route('pelanggan.login')
                ->with('success', 'Password berhasil direset. Silakan masuk dengan password baru.');
        }

        return back()->withErrors(['email' => 'Tautan reset tidak valid atau kedaluwarsa.']);
    }

    public function verifyCustomerEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $customer = User::whereKey($id)
            ->where('role', 'Pelanggan')
            ->firstOrFail();

        abort_if(
            $customer->email === null || ! hash_equals(sha1($customer->email), $hash),
            403,
        );

        if (! $customer->hasVerifiedEmail()) {
            $customer->markEmailAsVerified();
        }

        if ($request->user()?->getAuthIdentifier() === $customer->getAuthIdentifier()) {
            return redirect()
                ->route('pelanggan.akun')
                ->with('success', 'Email berhasil diverifikasi.');
        }

        return redirect()
            ->route('pelanggan.login')
            ->with('status', 'Email berhasil diverifikasi.');
    }

    // Ganti password akun yang sedang login setelah password lama dicek dulu.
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

        // Kalau password lama nggak cocok, perubahan nggak dilanjutkan.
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
        // Simpan peran dulu buat tahu mau diarahkan ke halaman login yang mana setelah logout.
        $role = Auth::user()->role ?? 'Pelanggan';
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $role === 'Pelanggan'
            ? redirect()->route('pelanggan.login')
            : redirect()->route('login');
    }
}
