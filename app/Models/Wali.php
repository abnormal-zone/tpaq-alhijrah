<?php

namespace App\Models;

use App\Services\PesanWali;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/** Orang tua atau wali santri yang masuk ke portal wali. Hanya bisa melihat data anaknya sendiri. */
class Wali extends Authenticatable
{
    protected $table = 'wali';

    protected $fillable = ['nama', 'no_hp', 'password', 'aktif', 'terakhir_masuk', 'info_dibaca_pada', 'keuangan_dibaca_pada'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['aktif' => true];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
            'terakhir_masuk' => 'datetime',
            'info_dibaca_pada' => 'datetime',
            'keuangan_dibaca_pada' => 'datetime',
        ];
    }

    public function santri(): BelongsToMany
    {
        return $this->belongsToMany(Santri::class, 'wali_santri')->orderBy('nama');
    }

    /** No. HP disimpan seragam (62812...), apa pun cara mengetiknya. */
    public function setNoHpAttribute(?string $v): void
    {
        $this->attributes['no_hp'] = PesanWali::nomor($v) ?? preg_replace('/\D/', '', (string) $v);
    }

    /** 0812-3456-7890 untuk ditampilkan. */
    public function getNoTampilAttribute(): string
    {
        $d = '0'.substr($this->no_hp, 2);

        return trim(chunk_split($d, 4, '-'), '-');
    }

    /** Password awal yang mudah diketik: 8 huruf kecil dan angka, tanpa yang mirip (l, 1, o, 0). */
    public static function passwordAcak(): string
    {
        $abjad = 'abcdefghjkmnpqrstuvwxyz23456789';
        $hasil = '';
        for ($i = 0; $i < 8; $i++) {
            $hasil .= $abjad[random_int(0, strlen($abjad) - 1)];
        }

        return $hasil;
    }

    /** Tautan WhatsApp berisi info masuk portal, untuk dikirim admin. */
    public function tautanInfoMasuk(string $password): string
    {
        $anak = $this->santri->pluck('nama')->implode(', ');
        $isi = "Assalamu'alaikum Bapak/Ibu {$this->nama}.\n\n"
            ."Portal Wali Santri TPAQ Al-Hijrah sudah bisa dipakai untuk melihat absensi, perkembangan belajar, dan status SPP ananda ({$anak}).\n\n"
            ."Alamat: ".route('wali.masuk')."\n"
            ."No. HP: ".$this->no_tampil."\n"
            ."Password: {$password}\n\n"
            ."Setelah masuk, ketuk \"Pasang aplikasi\" agar portal tersimpan di layar HP seperti aplikasi. Mohon ganti password di menu Profil.";

        return 'https://wa.me/'.$this->no_hp.'?text='.rawurlencode($isi);
    }
}
