<?php

namespace App\Http\Controllers;

use App\Models\Pendaftar;
use App\Models\Santri;
use App\Services\Gambar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Formulir pendaftaran santri online untuk orang tua/wali. */
class PendaftaranController extends Controller
{
    public function form()
    {
        return view('publik.daftar', ['m' => new Pendaftar()]);
    }

    public function kirim(Request $request)
    {
        // Jebakan bot: kolom tersembunyi ini harus kosong.
        if (filled($request->input('situs_web'))) {
            return redirect()->route('daftar.terkirim');
        }

        $kunci = 'daftar:'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 10)) {
            return back()->withInput()->with('galat', 'Terlalu banyak pendaftaran dari perangkat ini. Coba lagi besok atau hubungi pengurus.');
        }

        $aturan = Santri::aturanDataDiri();
        $aturan['wa_wali'][0] = 'required';
        $aturan['setuju'] = ['accepted'];

        $data = $request->validate($aturan, Santri::pesanDataDiri() + [
            'setuju.accepted' => 'Centang persetujuan orang tua/wali untuk melanjutkan.',
            'wa_wali.required' => 'No. Tlp/WA orang tua/wali wajib diisi supaya pengurus bisa menghubungi Anda.',
        ], Santri::atributDataDiri());

        unset($data['setuju'], $data['foto']);
        if ($request->hasFile('foto')) {
            $data['foto'] = Gambar::simpanKompres($request->file('foto'), 'foto-pendaftar');
        }

        $p = Pendaftar::create($data + ['setuju_pada' => now(), 'status' => 'baru']);
        RateLimiter::hit($kunci, 86400);

        return redirect()->route('daftar.terkirim')->with('nomor', $p->id)->with('nama', $p->nama);
    }

    public function terkirim()
    {
        return view('publik.daftar-terkirim');
    }
}
