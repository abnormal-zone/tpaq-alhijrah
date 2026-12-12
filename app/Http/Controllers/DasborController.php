<?php

namespace App\Http\Controllers;

use App\Models\Kelompok;
use App\Models\Pengumuman;
use App\Models\Santri;
use App\Models\Sesi;
use App\Models\Tagihan;
use Illuminate\Http\Request;

class DasborController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $hariIni = today()->toDateString();
        $data = [
            'user' => $user,
            'info' => Pengumuman::terbit('internal')->limit(5)->get(),
        ];

        if ($user->is_ustadz) {
            $data['kelompokSaya'] = $user->kelompokDiampu()->aktif()->orderBy('nama')->get()
                ->each(function ($k) use ($hariIni) {
                    $k->sudahAbsen = Sesi::where('kelompok_id', $k->id)->whereDate('tanggal', $hariIni)->exists();
                });
        }

        if ($user->is_admin) {
            $sudah = Sesi::whereDate('tanggal', $hariIni)->pluck('kelompok_id');
            $data['belumAbsen'] = Kelompok::aktif()->whereNotIn('id', $sudah)->with('ustadz')->orderBy('nama')->get();
            $data['jumlahSantri'] = Santri::aktif()->count();
            $data['jumlahKelompok'] = Kelompok::aktif()->count();
            $data['hariKegiatan'] = today()->isWeekday();
            $data['pendaftarBaru'] = \App\Models\Pendaftar::where('status', 'baru')->count();
        }

        if ($user->is_admin || $user->is_bendahara) {
            $bulanIni = now()->format('Y-m');
            $data['tagihanBulanIni'] = Tagihan::where('bulan', $bulanIni)->where('status', '!=', 'batal')->count();
            $data['lunasBulanIni'] = Tagihan::where('bulan', $bulanIni)->where('status', 'lunas')->count();
            $data['santriMenunggak'] = Tagihan::belum()->distinct('santri_id')->count('santri_id');
        }

        return view('dasbor', $data);
    }

    public function pengumuman(Pengumuman $pengumuman)
    {
        if ($pengumuman->status !== 'terbit' || ! $pengumuman->terbit_pada || $pengumuman->terbit_pada->isFuture()) {
            abort(404);
        }

        return view('info-detail', ['p' => $pengumuman]);
    }
}
