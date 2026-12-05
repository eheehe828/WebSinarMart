<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Alias username agar lembar uji (owner, gudang1, kasir1, pemasok1)
     * tetap dapat login tanpa menduplikasi akun di database.
     */
    private const ALIAS_USERNAME = [
        'owner' => 'pemilik',
        'gudang1' => 'admin_gudang',
        'kasir1' => 'rina',
        'pemasok1' => 'pemasok',
    ];

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $kredensial = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $username = strtolower(trim($kredensial['username']));
        $username = self::ALIAS_USERNAME[$username] ?? $username;

        $pengguna = \App\Models\Pengguna::where('username', $username)->first();

        if (! $pengguna || ! Hash::check($kredensial['password'], $pengguna->password_hash)) {
            throw ValidationException::withMessages([
                'username' => 'Username atau password tidak sesuai.',
            ]);
        }

        if (! $pengguna->aktif) {
            throw ValidationException::withMessages([
                'username' => 'Akun Anda sudah dinonaktifkan.',
            ]);
        }

        Auth::login($pengguna, false);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil keluar dari sistem.');
    }
}
