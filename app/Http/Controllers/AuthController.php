<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (session()->has('auth_user')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $user = DB::table('users')->where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
<<<<<<< HEAD
            throw ValidationException::withMessages([
                'email' => 'Email atau password yang Anda masukkan tidak sesuai.',
            ]);
        }
=======
    throw ValidationException::withMessages([
        'email' => 'Email atau password yang Anda masukkan tidak sesuai.',
    ]);
}

if (($user->status ?? 'aktif') !== 'aktif') {
    throw ValidationException::withMessages([
        'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
    ]);
}
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d

        $request->session()->regenerate();
        $request->session()->put('auth_user', [
            'id_user' => (int) $user->id_user,
            'nama' => $user->nama,
            'email' => $user->email,
            'role' => strtolower($user->role),
        ]);

        return redirect()->intended(route('dashboard'))->with('success', 'Selamat datang, '.$user->nama.'.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('auth_user');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda berhasil keluar dari TransiStock.');
    }
}
