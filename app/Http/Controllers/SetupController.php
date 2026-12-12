<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/**
 * Membuat akun admin pertama di hosting tanpa SSH.
 * Hanya bisa dipakai jika belum ada user sama sekali dan TPAQ_SETUP_TOKEN diisi di .env.
 */
class SetupController extends Controller
{
    private function cekBoleh(): void
    {
        if (User::exists() || ! config('tpaq.setup_token')) {
            abort(404);
        }
    }

    public function form()
    {
        $this->cekBoleh();

        return view('auth.pasang');
    }

    public function simpan(Request $request)
    {
        $this->cekBoleh();

        $data = $request->validate([
            'token' => ['required', 'string'],
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if (! hash_equals((string) config('tpaq.setup_token'), $data['token'])) {
            return back()->withErrors(['token' => 'Token pemasangan salah.'])->withInput($request->except('password', 'password_confirmation', 'token'));
        }

        $user = User::create([
            'nama' => $data['nama'],
            'username' => $data['username'],
            'password' => $data['password'],
            'is_admin' => true,
            'aktif' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dasbor')->with('ok', 'Akun admin dibuat. Hapus TPAQ_SETUP_TOKEN dari .env.');
    }
}
