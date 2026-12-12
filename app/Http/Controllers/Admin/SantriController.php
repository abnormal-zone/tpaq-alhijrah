<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelompok;
use App\Models\Keanggotaan;
use App\Models\Santri;
use App\Services\Gambar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SantriController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari'));
        $status = $request->query('status', 'aktif');
        $kelompokId = $request->query('kelompok');

        $santri = Santri::query()
            ->with('keanggotaanAktif.kelompok')
            ->when($cari !== '', fn ($q) => $q->where('nama', 'like', '%'.$cari.'%'))
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($kelompokId, fn ($q) => $q->whereHas('keanggotaanAktif', fn ($k) => $k->where('kelompok_id', $kelompokId)))
            ->orderBy('nama')
            ->paginate(30)->withQueryString();

        return view('admin.santri.index', [
            'santri' => $santri,
            'cari' => $cari,
            'status' => $status,
            'kelompokId' => $kelompokId,
            'daftarKelompok' => Kelompok::aktif()->orderBy('nama')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.santri.form', [
            'santri' => new Santri(['tanggal_masuk' => today(), 'status' => 'aktif']),
            'daftarKelompok' => Kelompok::aktif()->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $request->validate(['kelompok_id' => ['nullable', 'exists:kelompok,id']]);

        $santri = DB::transaction(function () use ($data, $request) {
            $s = Santri::create($data);
            if ($request->filled('kelompok_id')) {
                Keanggotaan::create([
                    'santri_id' => $s->id,
                    'kelompok_id' => $request->kelompok_id,
                    'mulai' => $data['tanggal_masuk'],
                ]);
            }

            return $s;
        });

        return redirect()->route('admin.santri.show', $santri)->with('ok', 'Santri ditambahkan.');
    }

    public function show(Santri $santri)
    {
        $santri->load('keanggotaan.kelompok', 'keanggotaanAktif');

        return view('admin.santri.show', [
            'santri' => $santri,
            'daftarKelompok' => Kelompok::aktif()->orderBy('nama')->get(),
        ]);
    }

    public function edit(Santri $santri)
    {
        return view('admin.santri.form', ['santri' => $santri, 'daftarKelompok' => collect()]);
    }

    public function update(Request $request, Santri $santri)
    {
        $data = $this->validasi($request, $santri);

        DB::transaction(function () use ($santri, $data) {
            $statusLama = $santri->status;
            $santri->update($data);

            // Santri keluar atau lulus: keanggotaan kelompok ditutup hari ini.
            if (in_array($data['status'], ['keluar', 'lulus']) && ! in_array($statusLama, ['keluar', 'lulus'])) {
                $santri->keanggotaan()->whereNull('selesai')->update(['selesai' => today()->toDateString()]);
            }
        });

        return redirect()->route('admin.santri.show', $santri)->with('ok', 'Data santri disimpan.');
    }

    /**
     * Memindahkan santri ke kelompok lain.
     * Keanggotaan lama ditutup sehari sebelum tanggal pindah. Keanggotaan baru mulai pada tanggal pindah.
     */
    public function pindah(Request $request, Santri $santri)
    {
        $data = $request->validate([
            'kelompok_id' => ['required', 'exists:kelompok,id'],
            'mulai' => ['required', 'date_format:Y-m-d'],
        ], [], ['kelompok_id' => 'kelompok', 'mulai' => 'tanggal mulai']);

        $aktif = $santri->keanggotaan()->whereNull('selesai')->first();

        if ($aktif && (int) $aktif->kelompok_id === (int) $data['kelompok_id']) {
            return back()->with('galat', 'Santri sudah ada di kelompok itu.');
        }
        if ($aktif && $data['mulai'] <= $aktif->mulai->toDateString()) {
            return back()->with('galat', 'Tanggal pindah harus setelah '.\App\Support\Format::tanggal($aktif->mulai).'.');
        }

        DB::transaction(function () use ($santri, $aktif, $data) {
            if ($aktif) {
                $aktif->update(['selesai' => Carbon::parse($data['mulai'])->subDay()->toDateString()]);
            }
            Keanggotaan::create([
                'santri_id' => $santri->id,
                'kelompok_id' => $data['kelompok_id'],
                'mulai' => $data['mulai'],
            ]);
        });

        return back()->with('ok', $aktif ? 'Santri dipindahkan. Riwayat kelompok lama tetap tersimpan.' : 'Santri dimasukkan ke kelompok.');
    }

    private function validasi(Request $request, ?Santri $santri = null): array
    {
        $teks = fn (int $maks) => ['nullable', 'string', 'max:'.$maks];
        $tgl = ['nullable', 'date_format:Y-m-d', 'before:today'];

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => $teks(100),
            'tanggal_lahir' => $tgl,
            'anak_ke' => ['nullable', 'integer', 'min:1', 'max:30'],
            'dari_bersaudara' => ['nullable', 'integer', 'min:1', 'max:30', 'gte:anak_ke'],
            'alamat' => $teks(255),
            'nama_ayah' => $teks(100), 'tempat_lahir_ayah' => $teks(100), 'tanggal_lahir_ayah' => $tgl,
            'pekerjaan_ayah' => $teks(100), 'alamat_ayah' => $teks(255),
            'nama_ibu' => $teks(100), 'tempat_lahir_ibu' => $teks(100), 'tanggal_lahir_ibu' => $tgl,
            'pekerjaan_ibu' => $teks(100), 'alamat_ibu' => $teks(255),
            'nama_wali' => $teks(100),
            'wa_wali' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+ \-]+$/'],
            'tanggal_masuk' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(array_keys(Santri::STATUS))],
            'foto' => ['nullable', 'image', 'max:10240'],
        ], [
            'wa_wali.regex' => 'No. WA hanya boleh berisi angka.',
            'dari_bersaudara.gte' => '"Dari ... bersaudara" tidak boleh lebih kecil dari "anak ke".',
            'foto.image' => 'Foto harus berupa gambar (JPG atau PNG).',
            'foto.max' => 'Ukuran foto maksimal 10 MB.',
        ], [
            'jenis_kelamin' => 'jenis kelamin', 'tempat_lahir' => 'tempat lahir', 'tanggal_lahir' => 'tanggal lahir',
            'anak_ke' => 'anak ke', 'dari_bersaudara' => 'jumlah bersaudara',
            'tanggal_lahir_ayah' => 'tanggal lahir ayah', 'tanggal_lahir_ibu' => 'tanggal lahir ibu',
            'nama_wali' => 'nama wali', 'wa_wali' => 'no. WA orang tua/wali', 'tanggal_masuk' => 'tanggal masuk',
        ]);

        $data['berkas_akta'] = $request->boolean('berkas_akta');
        $data['berkas_kk'] = $request->boolean('berkas_kk');

        unset($data['foto']);
        if ($request->hasFile('foto')) {
            $data['foto'] = Gambar::simpanKompres($request->file('foto'), 'foto-santri');
            if ($santri?->foto) {
                Storage::disk('local')->delete($santri->foto);
            }
        }

        return $data;
    }

    /** Foto santri hanya untuk pengurus yang masuk. */
    public function foto(Santri $santri)
    {
        abort_unless($santri->foto && Storage::disk('local')->exists($santri->foto), 404);

        return Storage::disk('local')->response($santri->foto, null, ['Cache-Control' => 'private, max-age=86400']);
    }
}
