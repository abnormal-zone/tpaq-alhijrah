<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gaji;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Tagihan;
use App\Models\TransaksiKas;
use App\Services\Gambar;
use App\Services\Kas;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options as XlsxOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/** Panel Keuangan: ringkasan kas bulanan, kas lain-lain, laporan. */
class KeuanganController extends Controller
{
    public function index(Request $request)
    {
        $bulan = $this->bulan($request->query('bulan'));
        $kas = Kas::bulan($bulan);

        $grafik = collect(range(5, 0))->map(fn ($i) => Carbon::parse($bulan.'-01')->subMonths($i)->format('Y-m'))
            ->filter(fn ($b) => $b >= Kas::mulai())->map(fn ($b) => Kas::bulan($b))->values();

        // Gaji bulan ini yang belum dibayar, dibandingkan dengan saldo sekarang.
        $gajiBelum = Gaji::rekap($bulan)->filter(fn ($g) => ! $g->dibayar_pada)->sum('total');

        return view('admin.keuangan.index', [
            'bulan' => $bulan,
            'kas' => $kas,
            'grafik' => $grafik,
            'gajiBelum' => $gajiBelum,
            'tunggakan' => (int) Tagihan::where('status', 'belum')->sum('nominal'),
            'mulai' => Kas::mulai(),
            'adaSaldoAwal' => Pengaturan::ambil('kas_mulai') !== null,
            'saldoAwal' => (int) Pengaturan::ambil('kas_saldo_awal'),
        ]);
    }

    public function saldoAwal(Request $request)
    {
        $d = $request->validate([
            'kas_mulai' => ['required', 'date_format:Y-m'],
            'kas_saldo_awal' => ['required', 'integer', 'min:0', 'max:2000000000'],
        ], [], ['kas_mulai' => 'bulan mulai', 'kas_saldo_awal' => 'saldo awal']);
        Pengaturan::simpan($d);

        return redirect()->route('keuangan.index', ['bulan' => $d['kas_mulai']])->with('ok', 'Saldo awal kas tersimpan.');
    }

    public function kas(Request $request)
    {
        $bulan = $this->bulan($request->query('bulan'));

        return view('admin.keuangan.kas', [
            'bulan' => $bulan,
            'daftar' => TransaksiKas::where('tanggal', 'like', $bulan.'%')->orderByDesc('tanggal')->orderByDesc('id')->get(),
        ]);
    }

    public function simpanKas(Request $request)
    {
        $d = $request->validate([
            'jenis' => ['required', Rule::in(['masuk', 'keluar'])],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'kategori' => ['required', Rule::in(array_merge(...array_values(TransaksiKas::KATEGORI)))],
            'uraian' => ['required', 'string', 'max:255'],
            'nominal' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'bukti' => ['nullable', 'image', 'max:8192'],
        ], ['bukti.image' => 'Foto nota harus berupa gambar.'], ['uraian' => 'keterangan', 'bukti' => 'foto nota']);

        $d['bukti'] = $request->hasFile('bukti') ? Gambar::simpanKompres($request->file('bukti'), 'nota-kas') : null;
        TransaksiKas::create($d + ['dicatat_oleh' => $request->user()->id]);

        return redirect()->route('keuangan.kas', ['bulan' => substr($d['tanggal'], 0, 7)])
            ->with('ok', ($d['jenis'] === 'masuk' ? 'Pemasukan' : 'Pengeluaran').' '.Format::rupiah($d['nominal']).' tercatat.');
    }

    public function hapusKas(Request $request, TransaksiKas $transaksi)
    {
        $request->validate(['alasan' => ['required', 'string', 'min:3', 'max:255']]);
        $transaksi->keteranganAudit = 'Dihapus: '.$request->input('alasan');
        $transaksi->delete();

        return back()->with('ok', 'Transaksi dihapus. Riwayatnya tetap ada di Log audit.');
    }

    public function bukti(TransaksiKas $transaksi)
    {
        abort_unless($transaksi->bukti && Storage::disk('local')->exists($transaksi->bukti), 404);

        return response()->file(Storage::disk('local')->path($transaksi->bukti), ['Cache-Control' => 'private, max-age=3600']);
    }

    public function laporan(Request $request)
    {
        $bulan = $this->bulan($request->query('bulan'));

        return view('admin.keuangan.laporan', $this->dataLaporan($bulan));
    }

    public function excel(Request $request)
    {
        $bulan = $this->bulan($request->query('bulan'));
        $l = $this->dataLaporan($bulan);
        $k = $l['kas'];
        $opsi = new XlsxOptions();
        $opsi->setColumnWidth(14, 1);
        $opsi->setColumnWidth(22, 2);
        $opsi->setColumnWidth(40, 3);
        $opsi->setColumnWidth(16, 4, 5);
        $path = tempnam(sys_get_temp_dir(), 'kas');
        $w = new XlsxWriter($opsi);
        $w->openToFile($path);
        $w->getCurrentSheet()->setName('Kas '.$bulan);
        $tebal = (new Style())->withFontBold(true);
        $judul = (new Style())->withFontBold(true)->withFontColor('FFFFFF')->withBackgroundColor('1A8568');
        $w->addRow(Row::fromValuesWithStyle(['Laporan kas '.config('tpaq.nama_pendek').' '.Format::bulan($bulan)], $tebal));
        $w->addRow(Row::fromValues([]));
        foreach ([['Saldo awal', $k['saldo_awal']], ['SPP diterima', $k['spp']], ['Pemasukan lain', $k['masuk_lain']], ['Gaji ustadz dibayar', -$k['gaji']], ['Pengeluaran lain', -$k['keluar_lain']]] as [$a, $b]) {
            $w->addRow(Row::fromValues([$a, '', '', '', $b]));
        }
        $w->addRow(Row::fromValuesWithStyle(['Saldo akhir', '', '', '', $k['saldo_akhir']], $tebal));
        $w->addRow(Row::fromValues([]));
        $w->addRow(Row::fromValuesWithStyle(['Tanggal', 'Kategori', 'Keterangan', 'Masuk', 'Keluar'], $judul));
        foreach ($l['rincian'] as $r) {
            $w->addRow(Row::fromValues([$r['tanggal'], $r['kategori'], $r['uraian'], $r['masuk'] ?: '', $r['keluar'] ?: '']));
        }
        $w->close();

        return response()->download($path, 'laporan-kas-'.$bulan.'.xlsx')->deleteFileAfterSend();
    }

    /** Ringkasan plus rincian per transaksi: SPP per hari, gaji per ustadz, kas lain per baris. */
    private function dataLaporan(string $bulan): array
    {
        $rincian = collect();
        Pembayaran::where('dibatalkan', false)->where('tanggal', 'like', $bulan.'%')->get()
            ->groupBy(fn ($p) => $p->tanggal->toDateString())
            ->each(fn ($g, $t) => $rincian->push(['tanggal' => $t, 'kategori' => 'SPP', 'uraian' => 'SPP '.$g->count().' santri', 'masuk' => (int) $g->sum('jumlah'), 'keluar' => 0]));
        Gaji::with('user')->whereNotNull('dibayar_pada')->where('dibayar_pada', 'like', $bulan.'%')->get()
            ->each(fn ($g) => $rincian->push(['tanggal' => $g->dibayar_pada->toDateString(), 'kategori' => 'Gaji ustadz', 'uraian' => 'Gaji '.$g->user->nama.' ('.Format::bulan($g->bulan).')', 'masuk' => 0, 'keluar' => $g->total]));
        TransaksiKas::where('tanggal', 'like', $bulan.'%')->get()
            ->each(fn ($t) => $rincian->push(['tanggal' => $t->tanggal->toDateString(), 'kategori' => $t->kategori, 'uraian' => $t->uraian, 'masuk' => $t->jenis === 'masuk' ? $t->nominal : 0, 'keluar' => $t->jenis === 'keluar' ? $t->nominal : 0]));

        return ['bulan' => $bulan, 'kas' => Kas::bulan($bulan), 'rincian' => $rincian->sortBy('tanggal')->values()];
    }

    private function bulan(?string $b): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $b) && $b <= today()->format('Y-m') ? $b : today()->format('Y-m');
    }
}
