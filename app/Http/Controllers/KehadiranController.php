<?php

namespace App\Http\Controllers;

use App\Models\KehadiranUstadz;
use App\Models\Pengaturan;
use Illuminate\Http\Request;

/** Ustadz/ustadzah absen hadir sendiri, hanya dari area masjid dan pada jam absen. */
class KehadiranController extends Controller
{
    /** HP dengan akurasi lebih buruk dari ini dianggap tidak bisa dipercaya. */
    public const AKURASI_MAKS = 150;

    public function index(Request $request)
    {
        $u = $request->user();
        $bulan = today()->format('Y-m');
        $riwayat = KehadiranUstadz::where('user_id', $u->id)->where('tanggal', 'like', $bulan.'%')->orderByDesc('tanggal')->get();

        return view('kehadiran.index', [
            'hariIni' => $riwayat->first(fn ($k) => $k->tanggal->isToday()),
            'riwayat' => $riwayat,
            'p' => Pengaturan::semua(),
            'bukaAbsen' => $this->jamAbsen(),
            'ringkas' => $riwayat->countBy('status'),
            'hariKegiatan' => count(KehadiranUstadz::hariKegiatan($bulan)),
        ]);
    }

    public function hadir(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'akurasi' => ['required', 'numeric', 'min:0'],
        ], ['lat.required' => 'Lokasi HP belum terbaca. Izinkan akses lokasi lalu coba lagi.']);

        $p = Pengaturan::semua();
        if ($p['masjid_lat'] === null || $p['masjid_lng'] === null) {
            return back()->withErrors(['lokasi' => 'Titik lokasi masjid belum diatur admin.']);
        }
        if (! $this->jamAbsen()) {
            return back()->withErrors(['lokasi' => 'Absen hanya bisa pukul '.$p['absen_jam_mulai'].' sampai '.$p['absen_jam_selesai'].' WITA.']);
        }
        if (KehadiranUstadz::where('user_id', $u->id)->where('tanggal', today()->toDateString())->exists()) {
            return back()->withErrors(['lokasi' => 'Anda sudah tercatat hari ini.']);
        }

        $akurasi = (int) round($data['akurasi']);
        if ($akurasi > self::AKURASI_MAKS) {
            return back()->withErrors(['lokasi' => "Lokasi HP kurang akurat (±{$akurasi} m). Nyalakan GPS/mode akurasi tinggi, tunggu sebentar di luar ruangan, lalu coba lagi."]);
        }
        $jarak = KehadiranUstadz::jarak((float) $data['lat'], (float) $data['lng'], (float) $p['masjid_lat'], (float) $p['masjid_lng']);
        $radius = (int) $p['absen_radius'];
        if ($jarak > $radius) {
            return back()->withErrors(['lokasi' => "Anda berada sekitar {$jarak} m dari masjid. Absen hanya bisa dalam radius {$radius} m."]);
        }

        KehadiranUstadz::create([
            'user_id' => $u->id, 'tanggal' => today()->toDateString(), 'status' => 'hadir', 'jam' => now()->format('H:i:s'),
            'lat' => $data['lat'], 'lng' => $data['lng'], 'akurasi' => $akurasi, 'jarak' => $jarak,
        ]);

        return redirect()->route('kehadiran.index')->with('ok', 'Alhamdulillah, kehadiran tercatat pukul '.now()->format('H.i').' WITA.');
    }

    private function jamAbsen(): bool
    {
        $p = Pengaturan::semua();
        $j = now()->format('H:i');

        return $j >= $p['absen_jam_mulai'] && $j <= $p['absen_jam_selesai'];
    }
}
