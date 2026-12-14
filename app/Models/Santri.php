<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Santri extends Model
{
    use Auditable;

    protected $table = 'santri';

    protected $fillable = [
        'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'anak_ke', 'dari_bersaudara', 'alamat',
        'nama_ayah', 'tempat_lahir_ayah', 'tanggal_lahir_ayah', 'pekerjaan_ayah', 'alamat_ayah',
        'nama_ibu', 'tempat_lahir_ibu', 'tanggal_lahir_ibu', 'pekerjaan_ibu', 'alamat_ibu',
        'nama_wali', 'wa_wali', 'tanggal_masuk', 'status', 'foto', 'berkas_akta', 'berkas_kk',
    ];

    public const STATUS = ['aktif' => 'Aktif', 'cuti' => 'Cuti', 'keluar' => 'Keluar', 'lulus' => 'Lulus'];

    /** Data diri sesuai Formulir Pendaftaran, dipakai juga oleh formulir online. */
    public const KOLOM_DATA_DIRI = [
        'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'anak_ke', 'dari_bersaudara', 'alamat',
        'nama_ayah', 'tempat_lahir_ayah', 'tanggal_lahir_ayah', 'pekerjaan_ayah', 'alamat_ayah',
        'nama_ibu', 'tempat_lahir_ibu', 'tanggal_lahir_ibu', 'pekerjaan_ibu', 'alamat_ibu',
        'nama_wali', 'wa_wali',
    ];

    /** Aturan validasi data diri. */
    public static function aturanDataDiri(): array
    {
        $teks = fn (int $maks) => ['nullable', 'string', 'max:'.$maks];
        $tgl = ['nullable', 'date_format:Y-m-d', 'before:today'];

        return [
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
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
            'foto' => ['nullable', 'image', 'max:10240'],
        ];
    }

    public static function pesanDataDiri(): array
    {
        return [
            'wa_wali.regex' => 'No. WA hanya boleh berisi angka.',
            'dari_bersaudara.gte' => '"Dari ... bersaudara" tidak boleh lebih kecil dari "anak ke".',
            'foto.image' => 'Foto harus berupa gambar (JPG atau PNG).',
            'foto.max' => 'Ukuran foto maksimal 10 MB.',
            'jenis_kelamin.in' => 'Pilih jenis kelamin.',
        ];
    }

    public static function atributDataDiri(): array
    {
        return [
            'jenis_kelamin' => 'jenis kelamin', 'tempat_lahir' => 'tempat lahir', 'tanggal_lahir' => 'tanggal lahir',
            'anak_ke' => 'anak ke', 'dari_bersaudara' => 'jumlah bersaudara', 'nama_ayah' => 'nama ayah', 'nama_ibu' => 'nama ibu',
            'tanggal_lahir_ayah' => 'tanggal lahir ayah', 'tanggal_lahir_ibu' => 'tanggal lahir ibu',
            'nama_wali' => 'nama wali', 'wa_wali' => 'no. WA orang tua/wali', 'tanggal_masuk' => 'tanggal masuk',
        ];
    }

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => \App\Casts\Tanggal::class, 'tanggal_masuk' => \App\Casts\Tanggal::class,
            'tanggal_lahir_ayah' => \App\Casts\Tanggal::class, 'tanggal_lahir_ibu' => \App\Casts\Tanggal::class,
            'anak_ke' => 'integer', 'dari_bersaudara' => 'integer', 'berkas_akta' => 'boolean', 'berkas_kk' => 'boolean',
        ];
    }

    public function keanggotaan(): HasMany
    {
        return $this->hasMany(Keanggotaan::class)->orderByDesc('mulai');
    }

    public function keanggotaanAktif(): HasOne
    {
        return $this->hasOne(Keanggotaan::class)->whereNull('selesai')->latestOfMany('mulai');
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class)->orderBy('bulan');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class)->orderByDesc('tanggal');
    }

    /** Akun portal wali yang terkait dengan santri ini. */
    public function wali(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Wali::class, 'wali_santri');
    }

    public function scopeAktif($q)
    {
        return $q->where('status', 'aktif');
    }
}
