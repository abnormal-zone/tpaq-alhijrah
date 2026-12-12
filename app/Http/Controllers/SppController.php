<?php

namespace App\Http\Controllers;

use App\Models\BulanLibur;
use App\Models\Pembayaran;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Services\Csv;
use App\Services\Gambar;
use App\Services\TagihanService;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SppController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari'));
        $santri = Santri::query()
            ->when($cari !== '', fn ($q) => $q->where('nama', 'like', '%'.$cari.'%'))
            ->whereIn('status', ['aktif', 'cuti'])
            ->withCount(['tagihan as belum_count' => fn ($q) => $q->where('status', 'belum')])
            ->orderBy('nama')
            ->paginate(30)->withQueryString();

        $bulanIni = now()->format('Y-m');

        return view('spp.index', [
            'santri' => $santri,
            'cari' => $cari,
            'bulanIni' => $bulanIni,
            'sudahDibuat' => Tagihan::where('bulan', $bulanIni)->exists(),
            'libur' => BulanLibur::where('bulan', $bulanIni)->exists(),
        ]);
    }

    public function santri(Santri $santri)
    {
        $santri->load(['tagihan', 'pembayaran.tagihan', 'pembayaran.pencatat']);

        return view('spp.santri', [
            'santri' => $santri,
            'belum' => $santri->tagihan->where('status', 'belum')->values(),
        ]);
    }

    public function bayar(Request $request, Santri $santri)
    {
        $data = $request->validate([
            'tagihan' => ['required', 'array', 'min:1'],
            'tagihan.*' => ['integer'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'cara_bayar' => ['required', 'in:tunai,transfer'],
            'bukti' => ['nullable', 'image', 'max:8192'],
        ], [
            'tagihan.required' => 'Pilih minimal satu bulan.',
        ]);

        $pembayaran = DB::transaction(function () use ($request, $santri, $data) {
            // Kunci baris tagihan supaya tidak dibayar dua kali bersamaan.
            $tagihan = Tagihan::where('santri_id', $santri->id)
                ->whereIn('id', $data['tagihan'])
                ->lockForUpdate()
                ->get();

            if ($tagihan->count() !== count(array_unique($data['tagihan'])) || $tagihan->contains(fn ($t) => $t->status !== 'belum')) {
                throw ValidationException::withMessages(['tagihan' => 'Ada bulan yang sudah lunas atau tidak valid. Muat ulang halaman.']);
            }

            $bukti = $request->hasFile('bukti') ? Gambar::simpanKompres($request->file('bukti'), 'bukti') : null;

            $p = Pembayaran::create([
                'santri_id' => $santri->id,
                'tanggal' => $data['tanggal'],
                'cara_bayar' => $data['cara_bayar'],
                'jumlah' => $tagihan->sum('nominal'),
                'bukti' => $bukti,
                'dicatat_oleh' => $request->user()->id,
            ]);
            $p->tagihan()->attach($tagihan->pluck('id'));

            foreach ($tagihan as $t) {
                $t->keteranganAudit = 'Dibayar lewat pembayaran #'.$p->id;
                $t->update(['status' => 'lunas']);
            }

            return $p;
        });

        return redirect()->route('spp.santri', $santri)
            ->with('ok', 'Pembayaran '.Format::rupiah($pembayaran->jumlah).' tersimpan.');
    }

    public function pembayaran(Pembayaran $pembayaran)
    {
        $pembayaran->load(['santri', 'tagihan', 'pencatat', 'pembatal']);

        return view('spp.pembayaran', ['p' => $pembayaran]);
    }

    public function bukti(Pembayaran $pembayaran)
    {
        if (! $pembayaran->bukti || ! Storage::disk('local')->exists($pembayaran->bukti)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($pembayaran->bukti), ['Cache-Control' => 'private, max-age=3600']);
    }

    /** Pembayaran tidak pernah dihapus. Hanya dibatalkan dengan alasan, dan bulan terkait kembali Belum lunas. */
    public function batal(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:255']], [], ['alasan' => 'alasan']);

        if ($pembayaran->dibatalkan) {
            return back()->with('galat', 'Pembayaran ini sudah dibatalkan.');
        }

        DB::transaction(function () use ($request, $pembayaran, $data) {
            $pembayaran->keteranganAudit = 'Dibatalkan: '.$data['alasan'];
            $pembayaran->update([
                'dibatalkan' => true,
                'alasan_batal' => $data['alasan'],
                'dibatalkan_oleh' => $request->user()->id,
                'dibatalkan_pada' => now(),
            ]);
            foreach ($pembayaran->tagihan as $t) {
                if ($t->status === 'lunas') {
                    $t->keteranganAudit = 'Pembayaran #'.$pembayaran->id.' dibatalkan';
                    $t->update(['status' => 'belum']);
                }
            }
        });

        return redirect()->route('spp.santri', $pembayaran->santri_id)->with('ok', 'Pembayaran dibatalkan. Bulan terkait kembali Belum lunas.');
    }

    public function tambahTagihan(Request $request, Santri $santri)
    {
        $data = $request->validate(['bulan' => ['required', 'date_format:Y-m']]);

        $ada = Tagihan::where('santri_id', $santri->id)->where('bulan', $data['bulan'])->first();
        if ($ada && $ada->status !== 'batal') {
            return back()->with('galat', 'Tagihan '.Format::bulan($data['bulan']).' sudah ada.');
        }
        if ($ada) {
            $ada->keteranganAudit = 'Tagihan diaktifkan lagi';
            $ada->update(['status' => 'belum', 'alasan_batal' => null]);
        } else {
            Tagihan::create(['santri_id' => $santri->id, 'bulan' => $data['bulan'], 'nominal' => config('tpaq.nominal_spp'), 'status' => 'belum']);
        }

        return back()->with('ok', 'Tagihan '.Format::bulan($data['bulan']).' ditambahkan.');
    }

    public function batalTagihan(Request $request, Tagihan $tagihan)
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:255']]);
        if ($tagihan->status !== 'belum') {
            return back()->with('galat', 'Hanya tagihan Belum lunas yang bisa dibatalkan. Batalkan pembayarannya dulu.');
        }
        $tagihan->keteranganAudit = $data['alasan'];
        $tagihan->update(['status' => 'batal', 'alasan_batal' => $data['alasan']]);

        return back()->with('ok', 'Tagihan '.$tagihan->nama_bulan.' dibatalkan.');
    }

    public function tunggakan(Request $request)
    {
        $baris = Santri::query()
            ->whereHas('tagihan', fn ($q) => $q->where('status', 'belum'))
            ->withCount(['tagihan as jumlah_bulan' => fn ($q) => $q->where('status', 'belum')])
            ->withSum(['tagihan as total' => fn ($q) => $q->where('status', 'belum')], 'nominal')
            ->with(['tagihan' => fn ($q) => $q->where('status', 'belum')->orderBy('bulan'), 'keanggotaanAktif.kelompok'])
            ->orderByDesc('jumlah_bulan')->orderBy('nama')
            ->get();

        if ($request->query('unduh')) {
            return Csv::unduh('tunggakan-spp-'.now()->format('Y-m-d').'.csv',
                ['Nama', 'Kelompok', 'Status santri', 'Jumlah bulan', 'Total', 'Bulan', 'Nama wali', 'WA wali'],
                $baris->map(fn ($s) => [
                    $s->nama,
                    $s->keanggotaanAktif?->kelompok?->nama,
                    Santri::STATUS[$s->status],
                    $s->jumlah_bulan,
                    (int) $s->total,
                    $s->tagihan->map(fn ($t) => $t->nama_bulan)->implode(', '),
                    $s->nama_wali,
                    $s->wa_wali,
                ]));
        }

        return view('spp.tunggakan', ['baris' => $baris]);
    }

    public function laporan(Request $request)
    {
        $tahun = (int) ($request->query('tahun') ?: now()->year);

        $pembayaran = Pembayaran::sah()
            ->whereBetween('tanggal', [$tahun.'-01-01', $tahun.'-12-31'])
            ->get(['tanggal', 'jumlah']);

        $perBulan = [];
        for ($m = 1; $m <= 12; $m++) {
            $perBulan[sprintf('%d-%02d', $tahun, $m)] = ['jumlah' => 0, 'transaksi' => 0];
        }
        foreach ($pembayaran as $p) {
            $k = $p->tanggal->format('Y-m');
            $perBulan[$k]['jumlah'] += $p->jumlah;
            $perBulan[$k]['transaksi']++;
        }

        // Status tagihan per bulan tagihan (bukan bulan bayar).
        $statusTagihan = Tagihan::where('bulan', 'like', $tahun.'-%')
            ->select('bulan', 'status', DB::raw('count(*) as n'), DB::raw('sum(nominal) as total'))
            ->groupBy('bulan', 'status')->get()
            ->groupBy('bulan');

        $libur = BulanLibur::where('bulan', 'like', $tahun.'-%')->pluck('bulan')->all();

        if ($request->query('unduh')) {
            return Csv::unduh('laporan-spp-'.$tahun.'.csv',
                ['Bulan', 'Pemasukan', 'Jumlah transaksi', 'Tagihan lunas', 'Tagihan belum lunas', 'Keterangan'],
                collect($perBulan)->map(function ($v, $bulan) use ($statusTagihan, $libur) {
                    $st = $statusTagihan->get($bulan, collect())->keyBy('status');

                    return [Format::bulan($bulan), $v['jumlah'], $v['transaksi'],
                        (int) ($st['lunas']->n ?? 0), (int) ($st['belum']->n ?? 0),
                        in_array($bulan, $libur) ? 'Libur' : ''];
                })->values());
        }

        return view('spp.laporan', compact('tahun', 'perBulan', 'statusTagihan', 'libur'));
    }

    public function buatTagihan(TagihanService $service)
    {
        $bulan = now()->format('Y-m');
        $hasil = $service->buatUntukBulan($bulan);

        return back()->with('ok', $hasil['libur']
            ? Format::bulan($bulan).' ditandai libur. Tidak ada tagihan dibuat.'
            : $hasil['dibuat'].' tagihan baru dibuat untuk '.Format::bulan($bulan).'.');
    }
}
