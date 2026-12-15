<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Services\PesanWali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form()
    {
        return view('wali.masuk');
    }

    public function masuk(Request $request)
    {
        $data = $request->validate([
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ], [], ['no_hp' => 'no. HP']);

        $nomor = PesanWali::nomor($data['no_hp']) ?? preg_replace('/\D/', '', $data['no_hp']);

        // Batasi percobaan: 5 kali gagal per nomor dan IP, lalu tunggu.
        $kunci = 'wali|'.$nomor.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([
                'no_hp' => 'Terlalu banyak percobaan. Coba lagi dalam '.ceil(RateLimiter::availableIn($kunci) / 60).' menit.',
            ]);
        }

        $ok = Auth::guard('wali')->attempt(
            ['no_hp' => $nomor, 'password' => $data['password'], 'aktif' => true],
            $request->boolean('ingat')
        );

        if (! $ok) {
            RateLimiter::hit($kunci, 300);
            throw ValidationException::withMessages(['no_hp' => 'No. HP atau password salah.']);
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();
        Auth::guard('wali')->user()->forceFill(['terakhir_masuk' => now()])->save();

        return redirect()->intended(route('wali.beranda'));
    }

    public function keluar(Request $request)
    {
        Auth::guard('wali')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('wali.masuk');
    }

    public function profil()
    {
        $wali = Auth::guard('wali')->user();

        return view('wali.profil', [
            'wali' => $wali,
            'anak' => $wali->santri()->with('keanggotaanAktif.kelompok.ustadz')->get(),
            'info' => \App\Services\PortalWali::infoBayar(),
        ]);
    }

    public function formPassword()
    {
        return view('wali.password');
    }

    public function gantiPassword(Request $request)
    {
        $request->validate([
            'password_lama' => ['required', 'current_password:wali'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], [], ['password_lama' => 'password lama', 'password' => 'password baru']);

        Auth::guard('wali')->user()->update(['password' => $request->password]);

        return redirect()->route('wali.profil')->with('ok', 'Password sudah diganti.');
    }
}
