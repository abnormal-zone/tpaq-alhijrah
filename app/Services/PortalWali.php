<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Pengumuman;
use App\Models\Tagihan;
use App\Models\Wali;
use Illuminate\Support\Collection;

/** Data bersama portal wali: tagihan, pembayaran, pengumuman, dan tanda belum dibaca. */
class PortalWali
{
    public function __construct(private Wali $wali) {}

    public function idAnak(): Collection
    {
        return $this->wali->santri()->pluck('santri.id');
    }

    /** Tagihan SPP yang belum lunas untuk semua anak, bulan terlama dulu. */
    public function tagihanBelum(): Collection
    {
        return Tagihan::whereIn('santri_id', $this->idAnak())->where('status', 'belum')
            ->with('santri')->orderBy('bulan')->get();
    }

    /** Pembayaran sah (tidak dibatalkan) untuk semua anak, terbaru dulu. */
    public function pembayaran(?int $batas = null): Collection
    {
        return Pembayaran::whereIn('santri_id', $this->idAnak())->where('dibatalkan', false)
            ->with(['santri', 'tagihan'])->orderByDesc('tanggal')->orderByDesc('id')
            ->when($batas, fn ($q) => $q->limit($batas))->get();
    }

    /** Pengumuman untuk wali: publik dan khusus wali. Internal pengurus tidak ikut. */
    public static function pengumuman()
    {
        return Pengumuman::whereIn('sasaran', ['publik', 'wali'])
            ->where('status', 'terbit')
            ->where('terbit_pada', '<=', now())
            ->orderByDesc('terbit_pada');
    }

    /** Jumlah belum dibaca: [umum, keuangan]. Akun baru hanya menghitung yang muncul setelah akun dibuat. */
    public function belumDibaca(): array
    {
        $umum = self::pengumuman()->where('terbit_pada', '>', $this->wali->info_dibaca_pada ?? $this->wali->created_at)->count();
        $keuangan = Pembayaran::whereIn('santri_id', $this->idAnak())->where('dibatalkan', false)
            ->where('created_at', '>', $this->wali->keuangan_dibaca_pada ?? $this->wali->created_at)->count();

        return [$umum, $keuangan];
    }

    /** Info rekening dan kontak yang diatur admin. Kosong bila belum diatur. */
    public static function infoBayar(): array
    {
        return [
            'bank' => Pengaturan::ambil('bayar_bank'),
            'rekening' => Pengaturan::ambil('bayar_rekening'),
            'atas_nama' => Pengaturan::ambil('bayar_atas_nama'),
            'wa' => PesanWali::nomor(Pengaturan::ambil('portal_wa_admin')),
        ];
    }

    public static function tautanWa(?string $nomor, string $isi): ?string
    {
        return $nomor ? 'https://wa.me/'.$nomor.'?text='.rawurlencode($isi) : null;
    }
}
