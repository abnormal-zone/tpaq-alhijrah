<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\BulanLibur;
use App\Models\Pengumuman;
use App\Models\Perkembangan;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Models\Wali;
use App\Services\PortalWali;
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

    private function portal(): PortalWali
    {
        return new PortalWali($this->wali());
    }

    /** Santri harus anak wali yang masuk. Selain itu dianggap tidak ada. */
    private function anak(Santri $santri): Santri
    {
        abort_unless($this->wali()->santri()->whereKey($santri->id)->exists(), 404);

        return $santri;
    }

    /** Anak yang sedang dipilih (untuk wali dengan beberapa anak). Disimpan di sesi. */
    private function anakAktif(Request $request): ?Santri
    {
        $anak = $this->wali()->santri()->with('keanggotaanAktif.kelompok.ustadz')->get();
        $id = (int) ($request->query('anak') ?: session('wali_anak'));
        $pilih = $anak->firstWhere('id', $id) ?? $anak->first();
        if ($pilih) {
            session(['wali_anak' => $pilih->id]);
        }

        return $pilih;
    }

    private function bulanQuery(Request $request): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan')) ? $request->query('bulan') : today()->format('Y-m');
    }

    public function beranda(Request $request)
    {
        $pilih = $this->anakAktif($request);
        $semua = $this->wali()->santri()->get();
        $portal = $this->portal();
        $belum = $portal->tagihanBelum();
        $bulan = today()->format('Y-m');

        $ringkas = null;
        if ($pilih) {
            $absen = $this->absensiBulan($pilih, $bulan)->countBy('status');
            $ringkas = [
                'hadir' => $absen['H'] ?? 0,
                'tidak_hadir' => ($absen['I'] ?? 0) + ($absen['S'] ?? 0) + ($absen['A'] ?? 0),
                'tunggakan' => $belum->where('santri_id', $pilih->id)->count(),
                'perkembangan' => Perkembangan::where('santri_id', $pilih->id)->orderByDesc('tanggal')->first(),
            ];
        }

        return view('wali.beranda', [
            'wali' => $this->wali(),
            'semua' => $semua,
            'anak' => $pilih,
            'ringkas' => $ringkas,
            'totalTagihan' => $belum->sum('nominal'),
            'jumlahBulan' => $belum->count(),
            'slide' => PortalWali::pengumuman()->whereNotNull('gambar')->limit(5)->get(),
            'info' => PortalWali::pengumuman()->limit(3)->get(),
        ]);
    }

    public function anakDetail(Request $request, Santri $santri)
    {
        $this->anak($santri);
        session(['wali_anak' => $santri->id]);
        $santri->load('keanggotaanAktif.kelompok.ustadz');
        $tab = in_array($request->query('tab'), ['absensi', 'perkembangan', 'spp', 'profil']) ? $request->query('tab') : 'absensi';
        $data = ['santri' => $santri, 'tab' => $tab];

        if ($tab === 'absensi') {
            $bulan = $this->bulanQuery($request);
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
            $data += ['tagihan' => $tagihan, 'belum' => $tagihan->where('status', 'belum')];
        } else {
            $info = PortalWali::infoBayar();
            $data['tautanPerbaikan'] = PortalWali::tautanWa($info['wa'],
                "Assalamu'alaikum. Saya {$this->wali()->nama}, wali dari {$santri->nama}. Mohon perbaikan data ananda: ");
        }

        return view('wali.anak', $data);
    }

    /** Total tagihan semua anak, rincian bulan yang belum lunas, dan cara membayar. */
    public function tagihan()
    {
        $belum = $this->portal()->tagihanBelum();
        $info = PortalWali::infoBayar();
        $teks = "Assalamu'alaikum. Saya {$this->wali()->nama}, ingin konfirmasi pembayaran SPP: "
            .$belum->groupBy('santri_id')->map(fn ($t) => $t->first()->santri->nama.' ('.$t->map->nama_bulan->implode(', ').')')->implode('; ').'.';

        return view('wali.tagihan', [
            'belum' => $belum,
            'info' => $info,
            'tautanKonfirmasi' => $belum->count() ? PortalWali::tautanWa($info['wa'], $teks) : null,
        ]);
    }

    public function riwayat()
    {
        return view('wali.riwayat', ['daftar' => $this->portal()->pembayaran()]);
    }

    /** Kalender bulanan: hari belajar Senin sampai Jumat, bulan libur, dan absensi anak. */
    public function kalender(Request $request)
    {
        $anak = $this->anakAktif($request);
        $bulan = $this->bulanQuery($request);
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay();
        $absen = $anak ? $this->absensiBulan($anak, $bulan)->keyBy(fn ($a) => $a->sesi->tanggal->toDateString()) : collect();

        return view('wali.kalender', [
            'anak' => $anak,
            'bulan' => $bulan,
            'awal' => $awal,
            'absen' => $absen,
            'libur' => BulanLibur::where('bulan', $bulan)->first(),
            'liburMendatang' => BulanLibur::where('bulan', '>=', today()->format('Y-m'))->orderBy('bulan')->limit(6)->get(),
            'sebelum' => $awal->copy()->subMonth()->format('Y-m'),
            'sesudah' => $awal->copy()->addMonth()->format('Y-m'),
        ]);
    }

    /** Rapor sederhana: rekap kehadiran per bulan dan catatan perkembangan terakhir. */
    public function rapor(Request $request)
    {
        $anak = $this->anakAktif($request);
        $rekap = collect();
        if ($anak) {
            for ($i = 5; $i >= 0; $i--) {
                $b = today()->startOfMonth()->subMonths($i)->format('Y-m');
                $absen = $this->absensiBulan($anak, $b);
                if ($absen->isEmpty()) {
                    continue;
                }
                $rekap->push(['bulan' => $b, 'sesi' => $absen->count(), 'hadir' => $absen->where('status', 'H')->count()]);
            }
        }

        return view('wali.rapor', [
            'anak' => $anak,
            'rekap' => $rekap->reverse()->values(),
            'catatan' => $anak ? Perkembangan::where('santri_id', $anak->id)->orderByDesc('tanggal')->limit(5)->get() : collect(),
        ]);
    }

    public function foto(Santri $santri)
    {
        $this->anak($santri);
        abort_unless($santri->foto && Storage::disk('local')->exists($santri->foto), 404);

        return Storage::disk('local')->response($santri->foto, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    /** Menu Informasi: tab Informasi Umum (pengumuman) dan Notifikasi Keuangan. Membuka tab menandai sudah dibaca. */
    public function info(Request $request)
    {
        $tab = $request->query('tab') === 'keuangan' ? 'keuangan' : 'umum';
        $wali = $this->wali();
        [$belumUmum, $belumKeuangan] = $this->portal()->belumDibaca();
        $batasBaru = $tab === 'umum' ? ($wali->info_dibaca_pada ?? $wali->created_at) : ($wali->keuangan_dibaca_pada ?? $wali->created_at);

        $data = ['tab' => $tab, 'belumUmum' => $belumUmum, 'belumKeuangan' => $belumKeuangan, 'batasBaru' => $batasBaru];
        if ($tab === 'umum') {
            $data['daftar'] = PortalWali::pengumuman()->paginate(15)->withQueryString();
            $data['belumUmum'] = 0;
            $wali->forceFill(['info_dibaca_pada' => now()])->save();
        } else {
            $data['pembayaran'] = $this->portal()->pembayaran(30);
            $data['tunggakan'] = $this->portal()->tagihanBelum()->groupBy('santri_id');
            $data['belumKeuangan'] = 0;
            $wali->forceFill(['keuangan_dibaca_pada' => now()])->save();
        }

        return view('wali.info', $data);
    }

    public function infoDetail(Pengumuman $pengumuman)
    {
        abort_unless(PortalWali::pengumuman()->whereKey($pengumuman->id)->exists(), 404);

        return view('wali.info-detail', ['p' => $pengumuman]);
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
