<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mengecilkan foto unggahan supaya hemat ruang hosting (target sekitar 200 KB).
 */
class Gambar
{
    public const TARGET_BYTE = 200 * 1024;

    public const SISI_MAKS = 1280;

    public static function simpanKompres(UploadedFile $file, string $folder, string $disk = 'local'): string
    {
        $nama = $folder.'/'.now()->format('Y/m').'/'.Str::random(24).'.jpg';

        if (! function_exists('imagecreatefromstring')) {
            // Tanpa ekstensi GD, simpan apa adanya (validasi ukuran tetap berlaku).
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $nama = preg_replace('/\.jpg$/', '.'.$ext, $nama);
            Storage::disk($disk)->put($nama, file_get_contents($file->getRealPath()));

            return $nama;
        }

        $info = @getimagesize($file->getRealPath());
        if (! $info) {
            throw ValidationException::withMessages(['bukti' => 'File bukan gambar yang bisa dibaca.']);
        }
        // Foto 12 MP butuh sekitar 50 MB memori saat diolah. Di atas 25 MP ditolak.
        if ($info[0] * $info[1] > 25_000_000) {
            throw ValidationException::withMessages(['bukti' => 'Resolusi foto terlalu besar. Kirim tangkapan layar atau foto biasa.']);
        }
        @ini_set('memory_limit', '256M');

        $src = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $src) {
            throw ValidationException::withMessages(['bukti' => 'File bukan gambar yang bisa dibaca.']);
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $skala = min(1, self::SISI_MAKS / max($w, $h));
        $nw = max(1, (int) round($w * $skala));
        $nh = max(1, (int) round($h * $skala));

        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        unset($src);
        // Diputar setelah dikecilkan supaya hemat memori.
        $dst = self::putarSesuaiExif($dst, $file->getRealPath());

        $data = '';
        for ($q = 80; $q >= 35; $q -= 10) {
            ob_start();
            imagejpeg($dst, null, $q);
            $data = ob_get_clean();
            if (strlen($data) <= self::TARGET_BYTE) {
                break;
            }
        }
        unset($dst);

        Storage::disk($disk)->put($nama, $data);

        return $nama;
    }

    private static function putarSesuaiExif($img, string $path)
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $o = $exif['Orientation'] ?? 1;
        $sudut = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;

        return $sudut ? imagerotate($img, $sudut, 0) : $img;
    }
}
