<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keanggotaan;
use App\Models\Kelompok;
use App\Models\Pendaftar;
use App\Models\Santri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Admin memeriksa pendaftaran online: terima menjadi santri, atau tolak. */
class PendaftarController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'baru');
        if (! array_key_exists($status, Pendaftar::STATUS)) {
            $status = 'baru';
        }

        return view('admin.pendaftar.index', [
            'daftar' => Pendaftar::where('status', $status)->latest()->paginate(30)->withQueryString(),
            'status' => $status,
            'jumlah' => Pendaftar::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(Pendaftar $pendaftar)
    {
        $kembar = Santri::whereRaw('LOWER(nama) = ?', [mb_strtolower($pendaftar->nama)])->get();

        return view('admin.pendaftar.show', [
            'p' => $pendaftar->load('santri', 'pemroses'),
            'kembar' => $kembar,
            'daftarKelompok' => Kelompok::aktif()->orderBy('nama')->get(),
        ]);
    }

    public function terima(Request $request, Pendaftar $pendaftar)
    {
        abort_unless($pendaftar->status === 'baru', 409, 'Pendaftaran ini sudah diproses.');

        $data = $request->validate([
            'kelompok_id' => ['nullable', 'exists:kelompok,id'],
            'tanggal_masuk' => ['required', 'date_format:Y-m-d'],
        ], [], ['kelompok_id' => 'kelompok', 'tanggal_masuk' => 'tanggal masuk']);

        $santri = DB::transaction(function () use ($pendaftar, $data, $request) {
            $p = Pendaftar::lockForUpdate()->findOrFail($pendaftar->id);
            abort_unless($p->status === 'baru', 409, 'Pendaftaran ini sudah diproses.');

            $foto = null;
            if ($p->foto && Storage::disk('local')->exists($p->foto)) {
                $foto = 'foto-santri/'.basename($p->foto);
                Storage::disk('local')->copy($p->foto, $foto);
            }

            $s = Santri::create($p->dataDiri() + [
                'tanggal_masuk' => $data['tanggal_masuk'],
                'status' => 'aktif',
                'foto' => $foto,
            ]);
            if (! empty($data['kelompok_id'])) {
                Keanggotaan::create(['santri_id' => $s->id, 'kelompok_id' => $data['kelompok_id'], 'mulai' => $data['tanggal_masuk']]);
            }

            $p->update(['status' => 'diterima', 'santri_id' => $s->id, 'diproses_oleh' => $request->user()->id, 'diproses_pada' => now()]);

            return $s;
        });

        return redirect()->route('admin.santri.show', $santri)
            ->with('ok', 'Pendaftaran diterima. '.$santri->nama.' sudah menjadi santri. Jangan lupa centang berkas akte dan KK saat fotokopinya diserahkan.');
    }

    public function tolak(Request $request, Pendaftar $pendaftar)
    {
        abort_unless($pendaftar->status === 'baru', 409, 'Pendaftaran ini sudah diproses.');

        $data = $request->validate(['catatan' => ['required', 'string', 'min:3', 'max:255']], [], ['catatan' => 'alasan']);

        $pendaftar->update(['status' => 'ditolak', 'catatan' => $data['catatan'], 'diproses_oleh' => $request->user()->id, 'diproses_pada' => now()]);

        return redirect()->route('admin.pendaftar.index')->with('ok', 'Pendaftaran '.$pendaftar->nama.' ditolak.');
    }

    public function foto(Pendaftar $pendaftar)
    {
        abort_unless($pendaftar->foto && Storage::disk('local')->exists($pendaftar->foto), 404);

        return Storage::disk('local')->response($pendaftar->foto, null, ['Cache-Control' => 'private, max-age=86400']);
    }
}
