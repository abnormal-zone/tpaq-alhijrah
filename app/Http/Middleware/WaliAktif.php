<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Akun wali yang dinonaktifkan admin langsung keluar, walau masih punya sesi atau cookie "ingat saya". */
class WaliAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $wali = Auth::guard('wali')->user();
        if (! $wali || ! $wali->aktif) {
            Auth::guard('wali')->logout();

            return redirect()->route('wali.masuk')->withErrors(['no_hp' => 'Akun tidak aktif. Hubungi admin TPAQ.']);
        }

        return $next($request);
    }
}
