<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Kelompok;
use App\Models\Santri;
use App\Models\Sesi;
use App\Services\Csv;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AbsensiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $q = Kelompok::aktif()->with('ustadz')->orderBy('nama');
        if (! $user->is_admin) {
            $q->where('ustadz_id', $user->id);
        }
        $kelompok = $q->get();

        // Ustadz dengan satu kelompok langsung dibawa ke form absensi.
        if (! $user->is_admin && $kelompok->count() === 1) {
            return redirect()->route('absensi.form', $kelompok->first());
        }

        $hariIni = today()->toDateString();
        $sudah = Sesi::whereDate('tanggal', $hariIni)->pluck('kelompok_id')->all();

        return view('absensi.index', compact('kelompok', 'sudah'));
    }

    public function form(Request $request, Kelompok $kelompok)
    {
        $this->cekAkses($request, $kelompok);
        $tanggal = $this->tanggalDiminta($request);
        $this->cekBatasTanggal($request, $tanggal);

        $sesi = Sesi::where('kelompok_id', $kelompok->id)->whereDate('tanggal', $tanggal)->first();
        $tersimpan = $sesi ? $sesi->absensi()->get()->keyBy('santri_id') : collect();
        $anggota = $kelompok->anggotaPada($tanggal);

        return view('absensi.form', [
            'kelompok' => $kelompok,
            'tanggal' => $tanggal,
            'sesi' => $sesi,
            'anggota' => $anggota,
            'tersimpan' => $tersimpan,
            'tanggalMin' => $this->tanggalMin($request),
            'akhirPekan' => Carbon::parse($tanggal)->isWeekend(),
        ]);
    }

    public function simpan(Request $request, Kelompok $kelompok)
    {
        $this->cekAkses($request, $kelompok);

        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status' => ['array'],
            'status.*' => [Rule::in(array_keys(Absensi::STATUS))],
            'catatan' => ['array'],
            'catatan.*' => ['nullable', 'string', 'max:255'],
        ]);
        $tanggal = $data['tanggal'];
        $this->cekBatasTanggal($request, $tanggal);

        // Hanya santri yang memang anggota kelompok pada tanggal itu yang disimpan.
        $anggota = $kelompok->anggotaPada($tanggal);

        DB::transaction(function () use ($request, $kelompok, $tanggal, $anggota, $data) {
            $sesi = Sesi::where('kelompok_id', $kelompok->id)->whereDate('tanggal', $tanggal)->first()
                ?? new Sesi(['kelompok_id' => $kelompok->id, 'tanggal' => $tanggal]);
            $sesi->fill([
                'ustadz_id' => $kelompok->ustadz_id,
                'diisi_oleh' => $request->user()->id,
                'diisi_pada' => now(),
            ])->save();

            foreach ($anggota as $s) {
                $status = $data['status'][$s->id] ?? 'H';
                $catatan = trim((string) ($data['catatan'][$s->id] ?? '')) ?: null;
                Absensi::updateOrCreate(
                    ['sesi_id' => $sesi->id, 'santri_id' => $s->id],
                    ['status' => $status, 'catatan' => $catatan]
                );
            }
        });

        $tidakHadir = collect($data['status'] ?? [])->filter(fn ($v) => $v !== 'H')->count();

        return redirect()->route('absensi.form', [$kelompok, 'tanggal' => $tanggal])
            ->with('ok', 'Absensi tersimpan. '.($anggota->count() - $tidakHadir).' hadir, '.$tidakHadir.' tidak hadir.');
    }

    public function rekapKelompok(Request $request, Kelompok $kelompok)
    {
        $this->cekAkses($request, $kelompok);
        $bulan = $this->bulanDiminta($request);
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01');
        $akhir = $awal->copy()->endOfMonth();

        $sesi = Sesi::where('kelompok_id', $kelompok->id)
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->with('absensi')->orderBy('tanggal')->get();

        $santriIds = $sesi->flatMap(fn ($s) => $s->absensi->pluck('santri_id'))->unique();
        $santri = Santri::whereIn('id', $santriIds)->orderBy('nama')->get();

        $grid = [];
        foreach ($sesi as $s) {
            foreach ($s->absensi as $a) {
                $grid[$a->santri_id][$s->tanggal->toDateString()] = $a->status;
            }
        }

        if ($request->query('unduh')) {
            $header = array_merge(['Nama'], $sesi->map(fn ($s) => $s->tanggal->format('d/m'))->all(), ['H', 'I', 'S', 'A']);
            $baris = $santri->map(function ($st) use ($sesi, $grid) {
                $isi = $sesi->map(fn ($s) => $grid[$st->id][$s->tanggal->toDateString()] ?? '')->all();
                $hit = array_count_values(array_filter($isi));

                return array_merge([$st->nama], $isi, [$hit['H'] ?? 0, $hit['I'] ?? 0, $hit['S'] ?? 0, $hit['A'] ?? 0]);
            });

            return Csv::unduh('absensi-'.str($kelompok->nama)->slug().'-'.$bulan.'.csv', $header, $baris);
        }

        return view('absensi.rekap-kelompok', compact('kelompok', 'bulan', 'sesi', 'santri', 'grid'));
    }

    public function rekapSantri(Request $request, Santri $santri)
    {
        $user = $request->user();
        $bulan = $this->bulanDiminta($request);
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01');
        $akhir = $awal->copy()->endOfMonth();

        $q = Absensi::where('santri_id', $santri->id)
            ->whereHas('sesi', fn ($q) => $q->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()]))
            ->with('sesi.kelompok');

        // Ustadz hanya melihat absensi dari sesi kelompok yang diampunya.
        if (! $user->is_admin) {
            $q->whereHas('sesi.kelompok', fn ($k) => $k->where('ustadz_id', $user->id));
            if (! (clone $q)->exists() && ! $this->santriDiKelompokUstadz($santri, $user->id)) {
                abort(403);
            }
        }

        $daftar = $q->get()->sortBy(fn ($a) => $a->sesi->tanggal)->values();
        $hitung = $daftar->countBy('status');

        return view('absensi.rekap-santri', compact('santri', 'bulan', 'daftar', 'hitung'));
    }

    // ---- bantuan ----

    private function cekAkses(Request $request, Kelompok $kelompok): void
    {
        if (! $request->user()->bolehAbsen($kelompok)) {
            abort(403, 'Ini bukan kelompok Anda.');
        }
    }

    private function santriDiKelompokUstadz(Santri $santri, int $ustadzId): bool
    {
        return $santri->keanggotaan()->whereNull('selesai')
            ->whereHas('kelompok', fn ($k) => $k->where('ustadz_id', $ustadzId))->exists();
    }

    private function tanggalDiminta(Request $request): string
    {
        $t = $request->query('tanggal');
        if ($t && preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && strtotime($t)) {
            return min($t, today()->toDateString());
        }

        return today()->toDateString();
    }

    private function bulanDiminta(Request $request): string
    {
        $b = $request->query('bulan');

        return ($b && preg_match('/^\d{4}-\d{2}$/', $b)) ? $b : now()->format('Y-m');
    }

    private function tanggalMin(Request $request): ?string
    {
        if ($request->user()->is_admin) {
            return null;
        }

        return today()->subDays(config('tpaq.batas_koreksi_hari'))->toDateString();
    }

    /** Ustadz hanya boleh mengisi atau mengoreksi 7 hari terakhir. Setelah itu lewat admin. */
    private function cekBatasTanggal(Request $request, string $tanggal): void
    {
        $min = $this->tanggalMin($request);
        if ($min && $tanggal < $min) {
            abort(403, 'Koreksi absensi lebih dari '.config('tpaq.batas_koreksi_hari').' hari harus lewat admin.');
        }
    }
}
