<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keanggotaan;
use App\Models\Kelompok;
use App\Models\Santri;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Options as XlsxOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

/**
 * Impor santri dari file Excel (.xlsx) atau CSV.
 * Alur: unduh template, unggah, lihat pratinjau, simpan.
 */
class ImporSantriController extends Controller
{
    /** Kolom template, urut seperti Formulir Pendaftaran. Kunci = nama kolom database. */
    public const KOLOM = [
        'nama' => 'Nama lengkap',
        'jenis_kelamin' => 'L/P',
        'tempat_lahir' => 'Tempat lahir',
        'tanggal_lahir' => 'Tanggal lahir',
        'anak_ke' => 'Anak ke',
        'dari_bersaudara' => 'Dari (jumlah bersaudara)',
        'alamat' => 'Alamat',
        'nama_ayah' => 'Nama ayah',
        'tempat_lahir_ayah' => 'Tempat lahir ayah',
        'tanggal_lahir_ayah' => 'Tanggal lahir ayah',
        'pekerjaan_ayah' => 'Pekerjaan ayah',
        'alamat_ayah' => 'Alamat ayah',
        'nama_ibu' => 'Nama ibu',
        'tempat_lahir_ibu' => 'Tempat lahir ibu',
        'tanggal_lahir_ibu' => 'Tanggal lahir ibu',
        'pekerjaan_ibu' => 'Pekerjaan ibu',
        'alamat_ibu' => 'Alamat ibu',
        'wa_wali' => 'No. Tlp/WA orang tua',
        'nama_wali' => 'Nama wali',
        'kelompok' => 'Kelompok',
        'tanggal_masuk' => 'Tanggal masuk',
    ];

    /** Nama judul lain yang juga dikenali. */
    private const ALIAS = ['nama' => 'nama', 'jeniskelamin' => 'jenis_kelamin', 'nowawali' => 'wa_wali', 'nowa' => 'wa_wali', 'notlpwa' => 'wa_wali', 'dari' => 'dari_bersaudara'];

    public const MAKS_BARIS = 1000;

    private const SESI = 'impor_santri';

    public function form(Request $request)
    {
        return view('admin.santri.impor', [
            'hasil' => null,
            'daftarKelompok' => Kelompok::aktif()->orderBy('nama')->pluck('nama'),
        ]);
    }

    public function template()
    {
        $opsi = new XlsxOptions();
        $opsi->setColumnWidth(28, 1, 8, 13);
        $opsi->setColumnWidth(6, 2);
        $opsi->setColumnWidth(18, 3, 9, 11, 14, 16);
        $opsi->setColumnWidth(15, 4, 10, 15, 21);
        $opsi->setColumnWidth(9, 5, 6);
        $opsi->setColumnWidth(30, 7, 12, 17);
        $opsi->setColumnWidth(22, 18, 19, 20);

        $path = tempnam(sys_get_temp_dir(), 'tpl');
        $w = new XlsxWriter($opsi);
        $w->openToFile($path);

        $judul = (new Style())->withFontBold(true)->withFontColor('FFFFFF')->withBackgroundColor('1A8568');
        $teks = (new Style())->withFormat('@');

        $w->getCurrentSheet()->setName('Santri');
        $w->addRow(Row::fromValuesWithStyle(array_values(self::KOLOM), $judul));
        // Baris kosong berformat teks, supaya nomor WA tidak kehilangan angka 0 di depan.
        for ($i = 0; $i < 200; $i++) {
            $w->addRow(Row::fromValuesWithStyle(array_fill(0, count(self::KOLOM), ''), $teks));
        }

        $petunjuk = $w->addNewSheetAndMakeItCurrent()->setName('Petunjuk');
        $petunjuk->setColumnWidth(95, 1);
        $w->addRow(Row::fromValuesWithStyle(['Petunjuk pengisian'], $judul));
        foreach ([
            'Isi data mulai baris ke-2 di lembar "Santri". Jangan ubah baris judul.',
            "Kolom wajib: Nama lengkap dan L/P (isi L atau P). Kolom lain boleh kosong.",
            'Tanggal ditulis HH/BB/TTTT, contoh 25/07/2015. Tanggal masuk kosong berarti hari ini.',
            'Kelompok ditulis sama dengan nama kelompok di aplikasi (daftar di bawah). Boleh dikosongkan.',
            "No. Tlp/WA orang tua contoh 081234567890. Nama wali diisi jika yang mengurus bukan ayah atau ibu.",
            "Anak ke dan Dari (jumlah bersaudara) diisi angka, contoh 2 dan 3.",
            'Santri dengan nama dan tanggal lahir yang sama dengan data yang sudah ada akan dilewati.',
            'Semua santri yang diimpor berstatus Aktif.',
            '',
            'Daftar kelompok aktif:',
        ] as $baris) {
            $w->addRow(Row::fromValues([$baris]));
        }
        foreach (Kelompok::aktif()->orderBy('nama')->pluck('nama') as $nama) {
            $w->addRow(Row::fromValues(['- '.$nama]));
        }

        $w->close();

        return response()->download($path, 'template-santri.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function pratinjau(Request $request)
    {
        $request->validate([
            'berkas' => ['required', 'file', 'max:2048', 'mimes:xlsx,csv,txt'],
        ], [
            'berkas.required' => 'Pilih berkas Excel dulu.',
            'berkas.mimes' => 'Berkas harus Excel (.xlsx) atau CSV.',
            'berkas.max' => 'Ukuran berkas maksimal 2 MB.',
            'berkas.uploaded' => 'Berkas gagal diunggah. Coba lagi.',
        ], ['berkas' => 'berkas']);

        $berkas = $request->file('berkas');

        try {
            $mentah = $this->baca($berkas->getRealPath(), strtolower($berkas->getClientOriginalExtension()));
        } catch (Throwable $e) {
            report($e);

            return back()->with('galat', 'Berkas tidak bisa dibaca. Pastikan memakai template dari aplikasi ini.');
        }

        if (count($mentah) > self::MAKS_BARIS) {
            return back()->with('galat', 'Maksimal '.self::MAKS_BARIS.' baris sekali impor.');
        }
        if ($mentah === []) {
            return back()->with('galat', 'Tidak ada data santri di berkas ini.');
        }

        $hasil = $this->periksa($mentah);
        $request->session()->put(self::SESI, array_values(array_filter($hasil, fn ($b) => $b['status'] === 'ok')));

        return view('admin.santri.impor', [
            'hasil' => $hasil,
            'daftarKelompok' => Kelompok::aktif()->orderBy('nama')->pluck('nama'),
        ]);
    }

    public function simpan(Request $request)
    {
        $baris = $request->session()->pull(self::SESI, []);
        if ($baris === []) {
            return redirect()->route('admin.santri.impor')->with('galat', 'Tidak ada data untuk disimpan. Unggah berkas lagi.');
        }

        $jumlah = DB::transaction(function () use ($baris) {
            $n = 0;
            foreach ($baris as $b) {
                // Periksa ulang duplikat, berjaga kalau tombol simpan ditekan dua kali.
                if ($this->sudahAda($b['data']['nama'], $b['data']['tanggal_lahir'])) {
                    continue;
                }
                $s = Santri::create($b['data'] + ['status' => 'aktif']);
                if ($b['kelompok_id']) {
                    Keanggotaan::create(['santri_id' => $s->id, 'kelompok_id' => $b['kelompok_id'], 'mulai' => $b['data']['tanggal_masuk']]);
                }
                $n++;
            }

            return $n;
        });

        return redirect()->route('admin.santri.index')->with('ok', $jumlah.' santri berhasil diimpor.');
    }

    /** @return array<int, array{baris:int, sel:array<string, mixed>}> */
    private function baca(string $path, string $ext): array
    {
        $reader = $ext === 'xlsx' ? new XlsxReader() : new CsvReader(new CsvOptions(FIELD_DELIMITER: $this->tebakPemisah($path)));
        $reader->open($path);

        $kunci = array_keys(self::KOLOM); // urutan bawaan bila tanpa baris judul
        $hasil = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $nomor = 0;
            foreach ($sheet->getRowIterator() as $row) {
                $nomor++;
                $nilai = $row->toArray();
                if ($nomor === 1 && $this->barisJudul($nilai)) {
                    $kunci = array_map(fn ($j) => $this->kunciJudul($j), $nilai);
                    continue;
                }
                $sel = array_fill_keys(array_keys(self::KOLOM), null);
                foreach ($nilai as $i => $v) {
                    if (isset($kunci[$i]) && $kunci[$i] !== null && $sel[$kunci[$i]] === null) {
                        $sel[$kunci[$i]] = $v;
                    }
                }
                if (trim(implode('', array_map(fn ($v) => $v instanceof DateTimeInterface ? 'x' : (string) $v, $sel))) === '') {
                    continue;
                }
                $hasil[] = ['baris' => $nomor, 'sel' => $sel];
                if (count($hasil) > self::MAKS_BARIS) {
                    break;
                }
            }
            break; // hanya lembar pertama
        }
        $reader->close();

        return $hasil;
    }

    private function barisJudul(array $nilai): bool
    {
        return is_string($nilai[0] ?? null) && str_contains(strtolower($nilai[0]), 'nama');
    }

    private function kunciJudul($judul): ?string
    {
        $n = preg_replace('/[^a-z]/', '', strtolower((string) $judul));
        if ($n === '') {
            return null;
        }
        foreach (self::KOLOM as $k => $label) {
            if (preg_replace('/[^a-z]/', '', strtolower($label)) === $n) {
                return $k;
            }
        }

        return self::ALIAS[$n] ?? null;
    }

    private function tebakPemisah(string $path): string
    {
        $awal = (string) file_get_contents($path, false, null, 0, 2000);

        return substr_count($awal, ';') > substr_count($awal, ',') ? ';' : ',';
    }

    private function periksa(array $mentah): array
    {
        $kelompok = Kelompok::aktif()->get(['id', 'nama']);
        $diBerkas = [];
        $hasil = [];
        $hariIni = today()->toDateString();

        foreach ($mentah as $m) {
            $s = $m['sel'];
            $galat = [];

            $nama = $this->teks($s['nama'], 100);
            if ($nama === null) {
                $galat[] = 'Nama kosong';
            }

            $jk = strtoupper(substr((string) $this->teks($s['jenis_kelamin']), 0, 1));
            if (! in_array($jk, ['L', 'P'])) {
                $galat[] = 'L/P harus diisi L atau P';
            }

            $tanggal = [];
            foreach (['tanggal_lahir' => 'Tanggal lahir', 'tanggal_lahir_ayah' => 'Tanggal lahir ayah', 'tanggal_lahir_ibu' => 'Tanggal lahir ibu'] as $k => $label) {
                $t = $this->tanggal($s[$k]);
                if ($t === false) {
                    $galat[] = $label.' tidak dikenali';
                } elseif ($t !== null && $t >= $hariIni) {
                    $galat[] = $label.' harus sebelum hari ini';
                }
                $tanggal[$k] = $t ?: null;
            }

            $tglMasuk = $this->tanggal($s['tanggal_masuk']);
            if ($tglMasuk === false) {
                $galat[] = 'Tanggal masuk tidak dikenali';
            }
            $tglMasuk = $tglMasuk ?: $hariIni;

            $anakKe = $this->angka($s['anak_ke']);
            $dari = $this->angka($s['dari_bersaudara']);
            if ($anakKe === false || $dari === false) {
                $galat[] = 'Anak ke / jumlah bersaudara harus angka';
            } elseif ($anakKe && $dari && $dari < $anakKe) {
                $galat[] = 'Jumlah bersaudara lebih kecil dari anak ke';
            }

            $kelompokId = null;
            $namaKelompok = $this->teks($s['kelompok']);
            if ($namaKelompok !== null) {
                $cocok = $this->cariKelompok($kelompok, $namaKelompok);
                if ($cocok) {
                    $kelompokId = $cocok->id;
                    $namaKelompok = $cocok->nama;
                } else {
                    $galat[] = 'Kelompok "'.$namaKelompok.'" tidak ditemukan';
                }
            }

            $status = $galat ? 'galat' : 'ok';
            $catatan = $galat;

            if (! $galat) {
                $kunci = mb_strtolower($nama).'|'.$tanggal['tanggal_lahir'];
                if (isset($diBerkas[$kunci])) {
                    $status = 'lewati';
                    $catatan = ['Ganda dengan baris '.$diBerkas[$kunci]];
                } elseif ($this->sudahAda($nama, $tanggal['tanggal_lahir'])) {
                    $status = 'lewati';
                    $catatan = ['Sudah ada di aplikasi'];
                }
                $diBerkas[$kunci] ??= $m['baris'];
            }

            $data = [
                'nama' => $nama,
                'jenis_kelamin' => $jk,
                'anak_ke' => $anakKe ?: null,
                'dari_bersaudara' => $dari ?: null,
                'wa_wali' => $this->nomorWa($s['wa_wali']),
                'tanggal_masuk' => $tglMasuk,
            ] + $tanggal;
            foreach (['tempat_lahir' => 100, 'alamat' => 255, 'nama_ayah' => 100, 'tempat_lahir_ayah' => 100, 'pekerjaan_ayah' => 100, 'alamat_ayah' => 255,
                'nama_ibu' => 100, 'tempat_lahir_ibu' => 100, 'pekerjaan_ibu' => 100, 'alamat_ibu' => 255, 'nama_wali' => 100] as $k => $maks) {
                $data[$k] = $this->teks($s[$k], $maks);
            }

            $hasil[] = [
                'baris' => $m['baris'],
                'status' => $status,
                'catatan' => $catatan,
                'kelompok' => $namaKelompok,
                'kelompok_id' => $kelompokId,
                'data' => $data,
            ];
        }

        return $hasil;
    }

    /** @return int|null|false */
    private function angka($v): int|null|false
    {
        if ($v === null || trim((string) $v) === '') {
            return null;
        }
        if (is_numeric($v) && (int) $v == $v && (int) $v >= 1 && (int) $v <= 30) {
            return (int) $v;
        }

        return false;
    }

    private function cariKelompok($kelompok, string $nama)
    {
        $n = mb_strtolower(trim($nama));

        return $kelompok->first(fn ($k) => mb_strtolower($k->nama) === $n)
            ?? $kelompok->first(fn ($k) => preg_match('/^'.preg_quote($n, '/').'(\s|\(|$)/u', mb_strtolower($k->nama)))
            ?? $kelompok->first(fn ($k) => mb_strtolower($k->nama) === 'kelompok '.$n);
    }

    private function sudahAda(string $nama, ?string $tglLahir): bool
    {
        return Santri::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->when($tglLahir, fn ($q) => $q->where('tanggal_lahir', $tglLahir), fn ($q) => $q->whereNull('tanggal_lahir'))
            ->exists();
    }

    private function teks($v, int $maks = 255): ?string
    {
        if ($v instanceof DateTimeInterface) {
            $v = $v->format('d/m/Y');
        }
        $v = trim(preg_replace('/\s+/u', ' ', (string) $v));

        return $v === '' ? null : mb_substr($v, 0, $maks);
    }

    /** @return string|null|false  Y-m-d, null bila kosong, false bila tidak dikenali */
    private function tanggal($v): string|null|false
    {
        if ($v instanceof DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        if ($v === null || trim((string) $v) === '') {
            return null;
        }
        if (is_int($v) || is_float($v) || preg_match('/^\d{5}(\.\d+)?$/', (string) $v)) {
            // Nomor seri tanggal Excel.
            $hari = (int) floor((float) $v);
            if ($hari > 1000 && $hari < 80000) {
                return Carbon::create(1899, 12, 30)->addDays($hari)->toDateString();
            }

            return false;
        }
        $v = trim((string) $v);
        if (preg_match('#^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})$#', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if (preg_match('#^(\d{4})-(\d{1,2})-(\d{1,2})$#', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }

        return false;
    }

    private function nomorWa($v): ?string
    {
        if ($v === null || $v instanceof DateTimeInterface) {
            return null;
        }
        if (is_float($v)) {
            $v = number_format($v, 0, '', '');
        }
        $d = preg_replace('/[^\d+]/', '', (string) $v);
        if ($d === '') {
            return null;
        }
        // Excel sering membuang angka 0 di depan: 81234... menjadi 081234...
        if (str_starts_with($d, '8')) {
            $d = '0'.$d;
        }

        return substr($d, 0, 20);
    }
}
