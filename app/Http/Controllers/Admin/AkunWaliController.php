<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Santri;
use App\Models\Wali;
use App\Services\PesanWali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Akun portal wali santri. Admin membuat akun, mengaitkan anak, dan mengatur ulang password. */
class AkunWaliController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari'));
        $daftar = Wali::with('santri')
            ->when($cari !== '', function ($q) use ($cari) {
                $digit = preg_replace('/\D/', '', $cari);
                $q->where(function ($q) use ($cari, $digit) {
                    $q->where('nama', 'like', "%{$cari}%")
                        ->orWhereHas('santri', fn ($s) => $s->where('nama', 'like', "%{$cari}%"));
                    if (strlen($digit) >= 4) {
                        $q->orWhere('no_hp', 'like', '%'.ltrim($digit, '0').'%');
                    }
                });
            })
            ->orderByDesc('aktif')->orderBy('nama')->paginate(30)->withQueryString();

        return view('admin.wali.index', [
            'daftar' => $daftar,
            'cari' => $cari,
            'siapDibuat' => count($this->kelompokNomorBaru()),
            'tanpaNomor' => Santri::whereIn('status', ['aktif', 'cuti'])->whereDoesntHave('wali')->get()
                ->filter(fn ($s) => PesanWali::nomor($s->wa_wali) === null)->count(),
            'kredensial' => session('kredensial', []),
            'pengaturan' => \App\Models\Pengaturan::semua(),
        ]);
    }

    /** Info rekening dan no. WA yang tampil di portal wali. */
    public function pengaturan(Request $request)
    {
        $data = $request->validate([
            'bayar_bank' => ['nullable', 'string', 'max:50'],
            'bayar_rekening' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 .\-]+$/'],
            'bayar_atas_nama' => ['nullable', 'string', 'max:100'],
            'portal_wa_admin' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+ \-]+$/'],
        ], [
            'bayar_rekening.regex' => 'No. rekening hanya boleh berisi angka.',
            'portal_wa_admin.regex' => 'No. WA hanya boleh berisi angka.',
        ]);
        \App\Models\Pengaturan::simpan($data);

        return redirect()->route('admin.wali.index')->with('ok', 'Info pembayaran portal wali disimpan.');
    }

    /**
     * Buat akun untuk semua nomor WA wali di data santri aktif yang belum punya akun.
     * Kakak beradik dengan nomor WA yang sama masuk ke satu akun.
     */
    public function buatOtomatis()
    {
        $kredensial = [];
        DB::transaction(function () use (&$kredensial) {
            foreach ($this->kelompokNomorBaru() as $nomor => $anak) {
                $wali = Wali::firstWhere('no_hp', $nomor);
                if ($wali) {
                    $wali->santri()->syncWithoutDetaching($anak->pluck('id'));

                    continue;
                }
                $password = Wali::passwordAcak();
                $nama = $anak->pluck('nama_wali')->filter()->first()
                    ?? $anak->pluck('nama_ibu')->filter()->first()
                    ?? $anak->pluck('nama_ayah')->filter()->first()
                    ?? 'Wali '.$anak->first()->nama;
                $wali = Wali::create(['nama' => $nama, 'no_hp' => $nomor, 'password' => $password, 'aktif' => true]);
                $wali->santri()->sync($anak->pluck('id'));
                $kredensial[] = $this->kartuKredensial($wali, $password);
            }
        });

        $pesan = $kredensial
            ? count($kredensial).' akun wali dibuat. Kirim info masuk lewat tombol WhatsApp di bawah. Password hanya tampil sekali.'
            : 'Tidak ada akun baru. Santri yang nomornya sudah punya akun langsung dikaitkan.';

        return redirect()->route('admin.wali.index')->with('ok', $pesan)->with('kredensial', $kredensial);
    }

    public function create()
    {
        return view('admin.wali.form', ['w' => new Wali(['aktif' => true]), 'semuaSantri' => $this->pilihanSantri(), 'dipilih' => []]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request, null);
        $password = Wali::passwordAcak();
        $wali = Wali::create($data + ['password' => $password]);
        $wali->santri()->sync($request->input('santri', []));

        return redirect()->route('admin.wali.index')
            ->with('ok', 'Akun wali dibuat. Kirim info masuk lewat tombol WhatsApp di bawah.')
            ->with('kredensial', [$this->kartuKredensial($wali, $password)]);
    }

    public function edit(Wali $wali)
    {
        return view('admin.wali.form', [
            'w' => $wali,
            'semuaSantri' => $this->pilihanSantri(),
            'dipilih' => $wali->santri()->pluck('santri.id')->all(),
        ]);
    }

    public function update(Request $request, Wali $wali)
    {
        $data = $this->validasi($request, $wali);
        $wali->update($data);
        $wali->santri()->sync($request->input('santri', []));
        if (! $wali->aktif) {
            // Paksa keluar dari semua HP: cookie "ingat saya" tidak berlaku lagi.
            $wali->forceFill(['remember_token' => null])->save();
        }

        return redirect()->route('admin.wali.index')->with('ok', 'Akun wali disimpan.');
    }

    public function resetPassword(Wali $wali)
    {
        $password = Wali::passwordAcak();
        $wali->forceFill(['password' => $password, 'remember_token' => null])->save();

        return redirect()->route('admin.wali.index')
            ->with('ok', 'Password '.$wali->nama.' diatur ulang. Kirim password baru lewat tombol WhatsApp.')
            ->with('kredensial', [$this->kartuKredensial($wali, $password)]);
    }

    /** Nomor WA (format 62...) dari santri aktif/cuti yang belum terkait akun wali, dikelompokkan per nomor. */
    private function kelompokNomorBaru(): array
    {
        return Santri::whereIn('status', ['aktif', 'cuti'])->whereDoesntHave('wali')->orderBy('nama')->get()
            ->groupBy(fn ($s) => PesanWali::nomor($s->wa_wali) ?? '')
            ->forget('')
            ->all();
    }

    private function kartuKredensial(Wali $wali, string $password): array
    {
        $wali->load('santri');

        return [
            'nama' => $wali->nama,
            'no_hp' => $wali->no_tampil,
            'anak' => $wali->santri->pluck('nama')->implode(', '),
            'password' => $password,
            'wa' => $wali->tautanInfoMasuk($password),
        ];
    }

    private function pilihanSantri()
    {
        return Santri::whereIn('status', ['aktif', 'cuti'])->with('wali')->orderBy('nama')->get();
    }

    private function validasi(Request $request, ?Wali $wali): array
    {
        $request->merge(['no_hp' => PesanWali::nomor($request->input('no_hp')) ?? $request->input('no_hp')]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'regex:/^62\d{8,13}$/', Rule::unique('wali', 'no_hp')->ignore($wali?->id)],
            'santri' => ['nullable', 'array'],
            'santri.*' => ['integer', 'exists:santri,id'],
        ], [
            'no_hp.regex' => 'No. HP tidak valid. Contoh: 081234567890.',
            'no_hp.unique' => 'No. HP ini sudah dipakai akun wali lain.',
        ], ['no_hp' => 'no. HP']);

        if (empty($data['santri'])) {
            throw ValidationException::withMessages(['santri' => 'Pilih minimal satu anak.']);
        }
        unset($data['santri']);
        $data['aktif'] = $wali ? $request->boolean('aktif') : true;

        return $data;
    }
}
