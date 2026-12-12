<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelompok;
use App\Models\Pengumuman;
use App\Models\PesanWa;
use App\Models\PesanWaPenerima;
use App\Services\PesanWali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Panel pemberitahuan WhatsApp ke orang tua: tiap pesan disesuaikan per santri, dikirim dengan satu ketukan. */
class PesanWaController extends Controller
{
    public function index()
    {
        return view('admin.pesan.index', [
            'daftar' => PesanWa::withCount(['penerima', 'penerima as terkirim_count' => fn ($q) => $q->whereNotNull('dikirim_pada')])
                ->latest()->paginate(20),
        ]);
    }

    public function create(Request $request)
    {
        $jenis = array_key_exists($request->query('jenis'), PesanWa::JENIS) ? $request->query('jenis') : 'laporan';
        $templat = PesanWali::templatBawaan($jenis);
        $judul = '';

        // Mulai dari pengumuman yang sudah ada.
        if ($p = Pengumuman::find($request->query('pengumuman'))) {
            $jenis = 'pengumuman';
            $judul = $p->judul;
            $ringkas = trim(preg_replace('/\s+/', ' ', strip_tags(\Illuminate\Support\Str::markdown($p->isi))));
            $templat = str_replace('Tulis pengumuman di sini.', '*'.$p->judul."*\n".\Illuminate\Support\Str::limit($ringkas, 700), $templat);
        }

        return view('admin.pesan.form', [
            'jenis' => $jenis,
            'judul' => $judul,
            'templat' => $templat,
            'bawaan' => collect(PesanWa::JENIS)->mapWithKeys(fn ($l, $k) => [$k => PesanWali::templatBawaan($k)]),
            'daftarKelompok' => Kelompok::aktif()->orderBy('nama')->get(),
            'daftarPengumuman' => Pengumuman::latest()->limit(15)->get(['id', 'judul']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(array_keys(PesanWa::JENIS))],
            'sasaran' => ['required', 'string', 'regex:/^(semua|menunggak|kelompok:\d+)$/'],
            'bulan' => ['nullable', 'date_format:Y-m'],
            'templat' => ['required', 'string', 'max:3000'],
        ], ['sasaran.regex' => 'Pilih sasaran pesan.'], ['templat' => 'isi pesan']);

        $santri = PesanWali::sasaran($data['sasaran']);
        if ($santri->isEmpty()) {
            return back()->withInput()->withErrors(['sasaran' => 'Tidak ada santri pada sasaran ini.']);
        }

        $pesan = DB::transaction(function () use ($data, $santri, $request) {
            $pesan = PesanWa::create($data + ['dibuat_oleh' => $request->user()->id]);
            foreach ($santri as $s) {
                $pesan->penerima()->create([
                    'santri_id' => $s->id,
                    'nama_santri' => $s->nama,
                    'nomor' => PesanWali::nomor($s->wa_wali),
                    'isi' => PesanWali::isi($data['templat'], $s, $data['bulan'] ?? null),
                ]);
            }

            return $pesan;
        });

        return redirect()->route('admin.pesan.show', $pesan)->with('ok', 'Pesan untuk '.$santri->count().' orang tua siap dikirim.');
    }

    public function show(PesanWa $pesan)
    {
        $penerima = $pesan->penerima()->get();

        return view('admin.pesan.show', [
            'pesan' => $pesan,
            'penerima' => $penerima,
            'terkirim' => $penerima->whereNotNull('dikirim_pada')->count(),
            'tanpaNomor' => $penerima->whereNull('nomor')->count(),
        ]);
    }

    /** Ditandai saat pengurus menekan tombol kirim (WhatsApp terbuka di tab baru). */
    public function tandai(Request $request, PesanWa $pesan, PesanWaPenerima $penerima)
    {
        abort_unless($penerima->pesan_wa_id === $pesan->id, 404);
        $kirim = $request->boolean('terkirim', true);
        $penerima->update(['dikirim_pada' => $kirim ? now() : null, 'dikirim_oleh' => $kirim ? $request->user()->id : null]);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'terkirim' => $pesan->penerima()->whereNotNull('dikirim_pada')->count()])
            : back();
    }

    public function destroy(PesanWa $pesan)
    {
        $pesan->delete();

        return redirect()->route('admin.pesan.index')->with('ok', 'Pesan dihapus.');
    }
}
