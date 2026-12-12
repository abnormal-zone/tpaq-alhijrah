@extends('layouts.app', ['judul' => 'Absen saya'])
@php($F = \App\Support\Format::class)

@section('isi')
<div class="kepala-halaman"><div><h1>Absen saya</h1><p>{{ $F::tanggal(today(), true) }}</p></div></div>
@if($errors->any())<div class="pesan galat"><x-ikon n="peringatan" /> <div>{{ $errors->first() }}</div></div>@endif

<div class="kartu absen-kartu">
    @if($hariIni)
        <span class="lingkar besar {{ $hariIni->status === 'hadir' ? 'ok' : '' }}"><x-ikon n="centang" u="34" /></span>
        <h2>{{ \App\Models\KehadiranUstadz::STATUS[$hariIni->status] }}</h2>
        <p class="abu">@if($hariIni->jam)Tercatat pukul {{ substr($hariIni->jam, 0, 5) }} WITA, {{ $hariIni->jarak }} m dari masjid.@else{{ $hariIni->catatan }}@endif</p>
    @elseif($p['masjid_lat'] === null)
        <span class="lingkar besar"><x-ikon n="lokasi" u="34" /></span>
        <h2>Belum bisa absen</h2><p class="abu">Admin belum mengatur titik lokasi masjid.</p>
    @elseif(! $bukaAbsen)
        <span class="lingkar besar"><x-ikon n="jam" u="34" /></span>
        <h2>Di luar jam absen</h2><p class="abu">Absen dibuka pukul {{ $p['absen_jam_mulai'] }} sampai {{ $p['absen_jam_selesai'] }} WITA, di area masjid.</p>
    @else
        <form method="post" action="{{ route('kehadiran.hadir') }}" id="f-absen">
            @csrf
            <input type="hidden" name="lat"><input type="hidden" name="lng"><input type="hidden" name="akurasi">
            <button type="button" class="tombol-absen" id="b-absen"><x-ikon n="lokasi" u="38" /><span>Hadir</span></button>
        </form>
        <p class="abu" id="st-absen" aria-live="polite">Tekan tombol saat Anda sudah di area masjid (radius {{ $p['absen_radius'] }} m). HP akan meminta izin lokasi.</p>
    @endif
</div>

<div class="grid grid-2" style="grid-template-columns:1fr 1fr;margin:14px 0">
    <div class="statistik"><div class="angka">{{ $ringkas['hadir'] ?? 0 }}<small style="font-size:.9rem;color:var(--abu)">/{{ $hariKegiatan }}</small></div><div class="kecil abu">Hadir bulan ini</div></div>
    <div class="statistik"><div class="angka">{{ ($ringkas['izin'] ?? 0) + ($ringkas['sakit'] ?? 0) }}</div><div class="kecil abu">Izin/sakit</div></div>
</div>

<div class="kartu tabel">
    <div class="kartu-judul" style="padding:14px 16px 0"><h3>Riwayat {{ $F::bulan(today()->format('Y-m')) }}</h3></div>
    @forelse($riwayat as $k)
        <div class="baris-daftar"><div class="isi"><strong>{{ $F::tanggal($k->tanggal, true) }}</strong>
            <span>{{ $k->jam ? 'Pukul '.substr($k->jam, 0, 5).' · '.$k->jarak.' m dari masjid' : ($k->catatan ?: 'Dicatat admin') }}</span></div>
            <span class="lencana {{ ['hadir' => 'hijau', 'izin' => 'kuning', 'sakit' => 'kuning', 'alpa' => 'merah'][$k->status] }}">{{ \App\Models\KehadiranUstadz::STATUS[$k->status] }}</span>
        </div>
    @empty
        <div class="kosong" style="padding:18px">Belum ada catatan bulan ini.</div>
    @endforelse
</div>

<script>
(function () {
    const b = document.getElementById('b-absen'); if (!b) return;
    const st = document.getElementById('st-absen'), f = document.getElementById('f-absen');
    b.addEventListener('click', () => {
        if (!window.isSecureContext || !navigator.geolocation) { st.textContent = 'Lokasi tidak bisa dibaca. Situs harus dibuka lewat https.'; return; }
        b.disabled = true; st.textContent = 'Membaca lokasi HP...';
        navigator.geolocation.getCurrentPosition(pos => {
            f.lat.value = pos.coords.latitude; f.lng.value = pos.coords.longitude; f.akurasi.value = pos.coords.accuracy;
            st.textContent = 'Lokasi terbaca (±' + Math.round(pos.coords.accuracy) + ' m). Menyimpan...';
            f.submit();
        }, err => {
            b.disabled = false;
            st.textContent = err.code === 1 ? 'Izin lokasi ditolak. Buka pengaturan browser, izinkan lokasi untuk situs ini, lalu coba lagi.'
                : 'Lokasi belum terbaca. Pastikan GPS menyala, lalu coba lagi.';
        }, {enableHighAccuracy: true, timeout: 20000, maximumAge: 0});
    });
})();
</script>
@endsection
