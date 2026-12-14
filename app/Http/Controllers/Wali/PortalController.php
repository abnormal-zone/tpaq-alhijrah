<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Pengumuman;
use App\Models\Perkembangan;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Models\Wali;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/** Portal wali santri: hanya baca, hanya data anak sendiri. */
class PortalController extends Controller
{
    private function wali(): Wali
    {
        return Auth::guard('wali')->user();
    }

    /** Santri harus anak wali yang masuk. Selain itu dianggap tidak ada. */
    private function anak(Santri $santri): Santri
    {
        abort_unless($this->wali()->santri()->whereKey($santri->id)->exists(), 404);

        return $santri;
    }

    public function beranda()
    {
        $bulan = today()->format('Y-m');
        $anak = $this->wali()->santri()->with('keanggotaanAktif.kelompok.ustadz')->get();

        $ringkas = $anak->mapWithKeys(function (Santri $s) use ($bulan) {
            $absen = $this->absensiBulan($s, $bulan)->countBy('status');
            $tunggak = Tagihan::where('santri_id', $s->id)->where('status', 'belum')->get();

            return [$s->id => [
                'hadir' => $absen['H'] ?? 0,
                'tidak_hadir' => ($absen['I'] ?? 0) + ($absen['S'] ?? 0) + ($absen['A'] ?? 0),
                'tunggakan' => $tunggak->count(),
                'nominal_tunggakan' => $tunggak->sum('nominal'),
                'perkembangan' => Perkembangan::where('santri_id', $s->id)->orderByDesc('tanggal')->first(),
            ]];
        });

        return view('wali.beranda', [
            'wali' => $this->wali(),
            'anak' => $anak,
            'ringkas' => $ringkas,
            'bulan' => $bulan,
            'info' => $this->pengumuman()->limit(3)->get(),
        ]);
    }

    public function anakDetail(Request $request, Santri $santri)
    {
        $this->anak($santri);
        $santri->load('keanggotaanAktif.kelompok.ustadz');
        $tab = in_array($request->query('tab'), ['absensi', 'perkembangan', 'spp', 'profil']) ? $request->query('tab') : 'absensi';
        $data = ['santri' => $santri, 'tab' => $tab, 'jumlahAnak' => $this->wali()->santri()->count()];

        if ($tab === 'absensi') {
            $bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan')) ? $request->query('bulan') : today()->format('Y-m');
            $daftar = $this->absensiBulan($santri, $bulan);
            $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01');
            $data += [
                'bulan' => $bulan,
                'daftar' => $daftar,
                'hitung' => $daftar->countBy('status'),
                'sebelum' => $awal->copy()->subMonth()->format('Y-m'),
                'sesudah' => $bulan < today()->format('Y-m') ? $awal->copy()->addMonth()->format('Y-m') : null,
            ];
        } elseif ($tab === 'perkembangan') {
            $data['daftar'] = Perkembangan::where('santri_id', $santri->id)->orderByDesc('tanggal')->paginate(20)->withQueryString();
        } elseif ($tab === 'spp') {
            $tagihan = Tagihan::where('santri_id', $santri->id)->where('status', '!=', 'batal')
                ->with(['pembayaran' => fn ($q) => $q->where('dibatalkan', false)])
                ->orderByDesc('bulan')->get();
            $data += [
                'tagihan' => $tagihan,
                'belum' => $tagihan->where('status', 'belum'),
            ];
        }

        return view('wali.anak', $data);
    }

    public function foto(Santri $santri)
    {
        $this->anak($santri);
        abort_unless($santri->foto && Storage::disk('local')->exists($santri->foto), 404);

        return Storage::disk('local')->response($santri->foto, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function info()
    {
        return view('wali.info', ['daftar' => $this->pengumuman()->paginate(15)]);
    }

    public function infoDetail(Pengumuman $pengumuman)
    {
        abort_unless($this->pengumuman()->whereKey($pengumuman->id)->exists(), 404);

        return view('wali.info-detail', ['p' => $pengumuman]);
    }

    /** Pengumuman untuk wali: yang publik dan yang khusus wali. Internal pengurus tidak ikut. */
    private function pengumuman()
    {
        return Pengumuman::whereIn('sasaran', ['publik', 'wali'])
            ->where('status', 'terbit')
            ->where('terbit_pada', '<=', now())
            ->orderByDesc('terbit_pada');
    }

    private function absensiBulan(Santri $santri, string $bulan)
    {
        $awal = $bulan.'-01';
        $akhir = Carbon::createFromFormat('Y-m-d', $awal)->endOfMonth()->toDateString();

        return Absensi::where('santri_id', $santri->id)
            ->whereHas('sesi', fn ($q) => $q->whereBetween('tanggal', [$awal, $akhir]))
            ->with('sesi.kelompok')
            ->get()
            ->sortByDesc(fn ($a) => $a->sesi->tanggal)
            ->values();
    }
}
