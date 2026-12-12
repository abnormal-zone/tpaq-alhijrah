<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelompok;
use App\Models\Keanggotaan;
use App\Models\Santri;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $data = $this->validasi($request);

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

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'nama_wali' => ['nullable', 'string', 'max:100'],
            'wa_wali' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+ \-]+$/'],
            'tanggal_masuk' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(array_keys(Santri::STATUS))],
        ], [
            'wa_wali.regex' => 'No. WA hanya boleh berisi angka.',
        ], [
            'jenis_kelamin' => 'jenis kelamin', 'tanggal_lahir' => 'tanggal lahir',
            'nama_wali' => 'nama wali', 'wa_wali' => 'no. WA wali', 'tanggal_masuk' => 'tanggal masuk',
        ]);
    }
}
