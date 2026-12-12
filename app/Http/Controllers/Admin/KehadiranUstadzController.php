<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KehadiranUstadz;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Rekap kehadiran ustadz/ustadzah, koreksi, dan pengaturan lokasi absen. */
class KehadiranUstadzController extends Controller
{
    public function index(Request $request)
    {
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? $request->query('bulan') : today()->format('Y-m');
        $hari = KehadiranUstadz::hariKegiatan($bulan);
        $ustadz = User::where('is_ustadz', true)->where('aktif', true)->orderBy('nama')->get();
        $data = KehadiranUstadz::where('tanggal', 'like', $bulan.'%')->get()->groupBy('user_id');

        return view('admin.kehadiran.index', [
            'bulan' => $bulan,
            'hari' => $hari,
            'ustadz' => $ustadz,
            'data' => $data,
            'p' => Pengaturan::semua(),
        ]);
    }

    public function koreksi(Request $request)
    {
        $d = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('is_ustadz', true)],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status' => ['required', Rule::in([...array_keys(KehadiranUstadz::STATUS), 'hapus'])],
            'catatan' => ['required', 'string', 'min:3', 'max:255'],
        ], [], ['catatan' => 'alasan']);

        $k = KehadiranUstadz::where('user_id', $d['user_id'])->where('tanggal', $d['tanggal'])->first();
        if ($d['status'] === 'hapus') {
            if ($k) {
                $k->keteranganAudit = $d['catatan'];
                $k->delete();
            }
        } else {
            $k ??= new KehadiranUstadz(['user_id' => $d['user_id'], 'tanggal' => $d['tanggal']]);
            $k->keteranganAudit = $d['catatan'];
            $k->fill(['status' => $d['status'], 'catatan' => $d['catatan'], 'dicatat_oleh' => $request->user()->id])->save();
        }

        return back()->with('ok', 'Kehadiran '.User::find($d['user_id'])->nama.' tanggal '.\App\Support\Format::tanggal($d['tanggal']).' diperbarui.');
    }

    public function pengaturan(Request $request)
    {
        $d = $request->validate([
            'masjid_lat' => ['required', 'numeric', 'between:-90,90'],
            'masjid_lng' => ['required', 'numeric', 'between:-180,180'],
            'absen_radius' => ['required', 'integer', 'between:20,1000'],
            'absen_jam_mulai' => ['required', 'date_format:H:i'],
            'absen_jam_selesai' => ['required', 'date_format:H:i', 'after:absen_jam_mulai'],
        ], [], ['masjid_lat' => 'garis lintang', 'masjid_lng' => 'garis bujur', 'absen_radius' => 'radius', 'absen_jam_mulai' => 'jam mulai', 'absen_jam_selesai' => 'jam selesai']);

        Pengaturan::simpan($d);

        return back()->with('ok', 'Pengaturan absen ustadz tersimpan.');
    }
}
