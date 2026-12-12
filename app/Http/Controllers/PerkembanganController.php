<?php

namespace App\Http\Controllers;

use App\Models\Kelompok;
use App\Models\Perkembangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Ustadz mencatat bacaan, hafalan, dan catatan per santri. */
class PerkembanganController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $q = Kelompok::aktif()->with('ustadz')->orderBy('nama');
        if (! $u->is_admin) {
            $q->where('ustadz_id', $u->id);
        }
        $kelompok = $q->get();
        if (! $u->is_admin && $kelompok->count() === 1) {
            return redirect()->route('perkembangan.form', $kelompok->first());
        }

        return view('perkembangan.index', compact('kelompok'));
    }

    public function form(Request $request, Kelompok $kelompok)
    {
        abort_unless($request->user()->bolehAbsen($kelompok), 403);
        $tanggal = $this->tanggal($request);
        $anggota = $kelompok->anggotaPada($tanggal);
        $ids = $anggota->pluck('id');

        return view('perkembangan.form', [
            'kelompok' => $kelompok,
            'tanggal' => $tanggal,
            'anggota' => $anggota,
            'hariIni' => Perkembangan::whereIn('santri_id', $ids)->where('tanggal', $tanggal)->get()->keyBy('santri_id'),
            // Catatan terakhir sebelum tanggal ini, sebagai pengingat.
            'terakhir' => Perkembangan::whereIn('santri_id', $ids)->where('tanggal', '<', $tanggal)->orderByDesc('tanggal')->get()->unique('santri_id')->keyBy('santri_id'),
        ]);
    }

    public function simpan(Request $request, Kelompok $kelompok)
    {
        abort_unless($request->user()->bolehAbsen($kelompok), 403);
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'p' => ['array'],
            'p.*.bacaan' => ['nullable', 'string', 'max:100'],
            'p.*.hafalan' => ['nullable', 'string', 'max:150'],
            'p.*.catatan' => ['nullable', 'string', 'max:255'],
        ], [], ['p.*.bacaan' => 'bacaan', 'p.*.hafalan' => 'hafalan', 'p.*.catatan' => 'catatan']);

        $anggota = $kelompok->anggotaPada($data['tanggal'])->pluck('id')->all();
        $n = 0;
        DB::transaction(function () use ($data, $anggota, $kelompok, $request, &$n) {
            foreach ($data['p'] ?? [] as $id => $isi) {
                if (! in_array((int) $id, $anggota, true)) {
                    continue;
                }
                $isi = array_map(fn ($v) => trim((string) $v) ?: null, array_intersect_key($isi, array_flip(['bacaan', 'hafalan', 'catatan'])));
                $ada = Perkembangan::where('santri_id', $id)->where('tanggal', $data['tanggal'])->first();
                if (! array_filter($isi)) {
                    $ada?->delete();

                    continue;
                }
                Perkembangan::updateOrCreate(
                    ['santri_id' => $id, 'tanggal' => $data['tanggal']],
                    $isi + ['kelompok_id' => $kelompok->id, 'dicatat_oleh' => $request->user()->id],
                );
                $n++;
            }
        });

        return redirect()->route('perkembangan.form', [$kelompok, 'tanggal' => $data['tanggal']])->with('ok', "Perkembangan $n santri tersimpan.");
    }

    private function tanggal(Request $request): string
    {
        $t = (string) $request->query('tanggal');

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && $t <= today()->toDateString() ? $t : today()->toDateString();
    }
}
