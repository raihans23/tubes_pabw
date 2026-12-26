<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function index()
    {
        $user = DB::table('users')->where('id_user', $this->currentUser()['id_user'])->first();
        return view('settings.index', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $id = $this->currentUser()['id_user'];
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id, 'id_user')],
        ]);
        DB::table('users')->where('id_user', $id)->update($data);
        $sessionUser = $this->currentUser();
        $sessionUser['nama'] = $data['nama'];
        $sessionUser['email'] = $data['email'];
        $request->session()->put('auth_user', $sessionUser);
        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $user = DB::table('users')->where('id_user', $this->currentUser()['id_user'])->first();
        if (!$user || !Hash::check($data['password_lama'], $user->password)) {
            throw ValidationException::withMessages(['password_lama' => 'Password saat ini tidak sesuai.']);
        }
        DB::table('users')->where('id_user', $user->id_user)->update(['password' => Hash::make($data['password_baru'])]);
        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
