<?php

namespace App\Http\Controllers;

use App\Models\Halaman;
use App\Models\Pengumuman;
use Illuminate\Support\Facades\Storage;

class PublikController extends Controller
{
    public function beranda()
    {
        return view('publik.beranda', [
            'halaman' => Halaman::ambil('beranda'),
            'pengumuman' => Pengumuman::terbit('publik')->limit(3)->get(),
        ]);
    }

    public function halaman(string $slug)
    {
        return view('publik.halaman', ['halaman' => Halaman::ambil($slug)]);
    }

    public function kontak()
    {
        return view('publik.kontak', [
            'kontak' => Halaman::ambil('kontak'),
            'faq' => Halaman::ambil('faq'),
        ]);
    }

    public function pengumuman()
    {
        return view('publik.pengumuman', [
            'daftar' => Pengumuman::terbit('publik')->paginate(10),
        ]);
    }

    public function pengumumanDetail(Pengumuman $pengumuman)
    {
        $this->cekPublik($pengumuman);

        return view('publik.pengumuman-detail', ['p' => $pengumuman]);
    }

    public function gambarPengumuman(Pengumuman $pengumuman)
    {
        // Gambar pengumuman internal hanya untuk pengurus; pengumuman wali untuk pengurus dan wali yang login.
        $boleh = $pengumuman->sasaran === 'publik' || auth()->check()
            || ($pengumuman->sasaran === 'wali' && auth('wali')->check());
        if (! $boleh) {
            abort(404);
        }
        if (! $pengumuman->gambar || ! Storage::disk('local')->exists($pengumuman->gambar)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($pengumuman->gambar), [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    private function cekPublik(Pengumuman $p): void
    {
        if ($p->sasaran !== 'publik' || $p->status !== 'terbit' || ! $p->terbit_pada || $p->terbit_pada->isFuture()) {
            abort(404);
        }
    }
}
