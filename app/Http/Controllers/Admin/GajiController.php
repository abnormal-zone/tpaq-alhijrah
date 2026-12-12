<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gaji;
use App\Models\User;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options as XlsxOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/** Rekap gaji bulanan ustadz/ustadzah: honor per kehadiran, ditambah tambahan, dikurangi potongan. */
class GajiController extends Controller
{
    public function index(Request $request)
    {
        $bulan = $this->bulan($request->query('bulan'));
        $baris = Gaji::rekap($bulan);

        return view('admin.gaji.index', [
            'bulan' => $bulan,
            'baris' => $baris,
            'terkunci' => $baris->contains(fn ($g) => $g->dikunci_pada),
            'adaDibayar' => $baris->contains(fn ($g) => $g->dibayar_pada),
        ]);
    }

    public function simpan(Request $request, string $bulan)
    {
        $bulan = $this->bulan($bulan);
        abort_if(Gaji::where('bulan', $bulan)->whereNotNull('dikunci_pada')->exists(), 409, 'Rekap bulan ini sudah dikunci.');

        $d = $request->validate([
            'g' => ['required', 'array'],
            'g.*.honor_per_hadir' => ['required', 'integer', 'min:0', 'max:10000000'],
            'g.*.tambahan' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'g.*.potongan' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'g.*.catatan' => ['nullable', 'string', 'max:255'],
        ], [], ['g.*.honor_per_hadir' => 'honor per hadir', 'g.*.tambahan' => 'tambahan', 'g.*.potongan' => 'potongan']);

        DB::transaction(function () use ($d, $bulan) {
            $ustadz = User::where('is_ustadz', true)->whereIn('id', array_keys($d['g']))->get()->keyBy('id');
            foreach ($d['g'] as $id => $isi) {
                if (! $u = $ustadz[$id] ?? null) {
                    continue;
                }
                if ((int) $u->honor_per_hadir !== (int) $isi['honor_per_hadir']) {
                    $u->update(['honor_per_hadir' => (int) $isi['honor_per_hadir']]);
                }
                Gaji::updateOrCreate(['bulan' => $bulan, 'user_id' => $id], [
                    'tambahan' => (int) ($isi['tambahan'] ?? 0),
                    'potongan' => (int) ($isi['potongan'] ?? 0),
                    'catatan' => trim((string) ($isi['catatan'] ?? '')) ?: null,
                ]);
            }
        });

        return redirect()->route('admin.gaji.index', ['bulan' => $bulan])->with('ok', 'Rekap gaji '.Format::bulan($bulan).' tersimpan.');
    }

    /** Membekukan angka: jumlah hadir dan honor tidak berubah lagi walau data kehadiran dikoreksi. */
    public function kunci(Request $request, string $bulan)
    {
        $bulan = $this->bulan($bulan);
        DB::transaction(function () use ($bulan, $request) {
            foreach (Gaji::rekap($bulan) as $g) {
                $g->keteranganAudit = 'Kunci rekap gaji';
                $g->fill(['dikunci_pada' => now(), 'diproses_oleh' => $request->user()->id])->save();
            }
        });

        return redirect()->route('admin.gaji.index', ['bulan' => $bulan])->with('ok', 'Rekap gaji '.Format::bulan($bulan).' dikunci. Sekarang bisa ditandai dibayar dan slip dicetak.');
    }

    public function bukaKunci(string $bulan)
    {
        $bulan = $this->bulan($bulan);
        if (Gaji::where('bulan', $bulan)->whereNotNull('dibayar_pada')->exists()) {
            return back()->withErrors(['kunci' => 'Tidak bisa dibuka karena sebagian gaji sudah ditandai dibayar. Batalkan tanda dibayar dulu.']);
        }
        Gaji::where('bulan', $bulan)->get()->each(function ($g) {
            $g->keteranganAudit = 'Buka kunci rekap gaji';
            $g->update(['dikunci_pada' => null]);
        });

        return back()->with('ok', 'Kunci dibuka. Angka kembali mengikuti data kehadiran terbaru.');
    }

    public function bayar(Request $request, Gaji $gaji)
    {
        abort_unless($gaji->dikunci_pada, 409, 'Kunci rekap bulan ini dulu.');
        $gaji->keteranganAudit = $gaji->dibayar_pada ? 'Batal tandai dibayar' : 'Tandai dibayar';
        $gaji->update(['dibayar_pada' => $gaji->dibayar_pada ? null : now(), 'diproses_oleh' => $request->user()->id]);

        return back()->with('ok', 'Gaji '.$gaji->user->nama.($gaji->dibayar_pada ? ' ditandai dibayar.' : ' batal ditandai dibayar.'));
    }

    public function slip(string $bulan, User $user)
    {
        $bulan = $this->bulan($bulan);
        $g = Gaji::rekap($bulan)->firstWhere('user_id', $user->id);
        abort_unless($g, 404);
        $hadir = \App\Models\KehadiranUstadz::where('user_id', $user->id)->where('tanggal', 'like', $bulan.'%')->orderBy('tanggal')->get();

        return view('admin.gaji.slip', ['g' => $g, 'bulan' => $bulan, 'kehadiran' => $hadir]);
    }

    public function excel(string $bulan)
    {
        $bulan = $this->bulan($bulan);
        $baris = Gaji::rekap($bulan);
        $opsi = new XlsxOptions();
        $opsi->setColumnWidth(30, 1);
        $opsi->setColumnWidth(14, 2, 3, 4, 5, 6, 7);
        $opsi->setColumnWidth(30, 8);
        $path = tempnam(sys_get_temp_dir(), 'gaji');
        $w = new XlsxWriter($opsi);
        $w->openToFile($path);
        $w->getCurrentSheet()->setName('Gaji '.$bulan);
        $tebal = (new Style())->withFontBold(true);
        $w->addRow(Row::fromValuesWithStyle(['Rekap gaji '.config('tpaq.nama_pendek').' '.Format::bulan($bulan)], $tebal));
        $w->addRow(Row::fromValues([$baris->contains(fn ($g) => $g->dikunci_pada) ? 'Status: dikunci' : 'Status: belum dikunci (angka sementara)']));
        $w->addRow(Row::fromValues([]));
        $w->addRow(Row::fromValuesWithStyle(['Nama', 'Hadir', 'Honor/hadir', 'Honor', 'Tambahan', 'Potongan', 'Total', 'Catatan', 'Dibayar'], (new Style())->withFontBold(true)->withFontColor('FFFFFF')->withBackgroundColor('1A8568')));
        foreach ($baris as $g) {
            $w->addRow(Row::fromValues([$g->user->nama, $g->jumlah_hadir, $g->honor_per_hadir, $g->honor, $g->tambahan, $g->potongan, $g->total, (string) $g->catatan, $g->dibayar_pada?->format('d/m/Y') ?? '']));
        }
        $w->addRow(Row::fromValuesWithStyle(['Jumlah', $baris->sum('jumlah_hadir'), '', $baris->sum('honor'), $baris->sum('tambahan'), $baris->sum('potongan'), $baris->sum('total')], $tebal));
        $w->close();

        return response()->download($path, 'rekap-gaji-'.$bulan.'.xlsx')->deleteFileAfterSend();
    }

    private function bulan(?string $b): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $b) && $b <= today()->format('Y-m') ? $b : today()->format('Y-m');
    }
}
