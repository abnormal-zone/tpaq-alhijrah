<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Halaman extends Model
{
    protected $table = 'halaman';

    protected $fillable = ['slug', 'judul', 'isi'];

    public const DAFTAR = [
        'beranda' => 'Beranda',
        'tentang' => 'Tentang dan Pengajar',
        'pendaftaran' => 'Pendaftaran',
        'kontak' => 'Kontak',
        'faq' => 'Pertanyaan Umum (FAQ)',
        'tata-tertib' => 'Tata Tertib Santri',
    ];

    public static function ambil(string $slug): self
    {
        return static::firstOrNew(['slug' => $slug], ['judul' => self::DAFTAR[$slug] ?? $slug, 'isi' => '']);
    }

    /** Isi ditulis dengan Markdown sederhana. HTML mentah dibuang. */
    public function isiHtml(): string
    {
        return Str::markdown((string) $this->isi, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
