@extends('layouts.app', ['judul' => 'Kehadiran ustadz'])
@php($F = \App\Support\Format::class)
@php($n = count($hari))

@section('isi')
<div class="kepala-halaman">
    <div><h1>Kehadiran ustadz</h1><p>{{ $F::bulan($bulan) }} · {{ $n }} hari kegiatan sampai hari ini</p></div>
    <form method="get" style="min-width:170px"><label for="bln" class="kecil">Ganti bulan</label>
        <input type="month" id="bln" name="bulan" value="{{ $bulan }}" max="{{ today()->format('Y-m') }}" onchange="this.form.submit()"></form>
</div>
@if($errors->any())<div class="pesan galat"><x-ikon n="peringatan" /> <div>{{ $errors->first() }}</div></div>@endif
@if($p['masjid_lat'] === null)<div class="pesan info"><x-ikon n="lokasi" /> <div>Titik masjid belum diatur. Ustadz belum bisa absen. Atur di bagian bawah halaman ini.</div></div>@endif

<div class="kartu tabel">
    @forelse($ustadz as $u)
        @php($k = ($data[$u->id] ?? collect())->keyBy(fn ($x) => $x->tanggal->toDateString()))
        @php($c = $k->countBy('status'))
        @php($tanpa = collect($hari)->reject(fn ($h) => $k->has($h) || $h === today()->toDateString())->count())
        <details class="baris-rekap">
            <summary class="baris-daftar">
                <span class="avatar {{ str_contains(strtolower($u->nama), 'ustadzah') ? 'p' : '' }}">{{ $F::inisial($u->nama) }}</span>
                <div class="isi"><strong>{{ $u->nama }}</strong>
                    <span>Hadir {{ $c['hadir'] ?? 0 }} · Izin {{ $c['izin'] ?? 0 }} · Sakit {{ $c['sakit'] ?? 0 }} · Alpa {{ $c['alpa'] ?? 0 }}@if($tanpa) · <b style="color:var(--merah)">{{ $tanpa }} tanpa keterangan</b>@endif</span></div>
                <span class="lencana {{ ($c['hadir'] ?? 0) >= $n ? 'hijau' : '' }}">{{ $c['hadir'] ?? 0 }}/{{ $n }}</span>
            </summary>
            <div class="kalender-hadir">
                @foreach($hari as $h)
                    @php($x = $k[$h] ?? null)
                    <button type="button" class="hr {{ $x->status ?? ($h === today()->toDateString() ? '' : 'tk') }}" data-u="{{ $u->id }}" data-t="{{ $h }}"
                        title="{{ $F::tanggal($h) }}: {{ $x ? \App\Models\KehadiranUstadz::STATUS[$x->status].($x->jam ? ' '.substr($x->jam, 0, 5).', '.$x->jarak.' m' : '').($x->catatan ? ' ('.$x->catatan.')' : '') : 'tanpa keterangan' }}">{{ (int) substr($h, 8) }}</button>
                @endforeach
            </div>
        </details>
    @empty
        <div class="kosong">Belum ada akun ustadz aktif.</div>
    @endforelse
</div>
<p class="kecil abu">Ketuk nama untuk melihat per tanggal. Ketuk tanggal untuk mengoreksi. Hijau hadir, kuning izin/sakit, merah alpa, garis putus tanpa keterangan.</p>

<div class="grid grid-2" style="align-items:start">
    <form method="post" action="{{ route('admin.kehadiran.koreksi') }}" class="kartu" id="f-koreksi">
        @csrf
        <div class="kartu-judul"><h3>Koreksi kehadiran</h3></div>
        <div class="medan"><label for="k-u">Ustadz/ustadzah</label>
            <select id="k-u" name="user_id" required>@foreach($ustadz as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach</select></div>
        <div class="medan"><label for="k-t">Tanggal</label><input type="date" id="k-t" name="tanggal" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" required></div>
        <div class="medan"><label for="k-s">Status</label>
            <select id="k-s" name="status">@foreach(\App\Models\KehadiranUstadz::STATUS as $kk => $l)<option value="{{ $kk }}">{{ $l }}</option>@endforeach<option value="hapus">Hapus catatan</option></select></div>
        <div class="medan"><label for="k-c">Alasan</label><input id="k-c" name="catatan" maxlength="255" required placeholder="Contoh: izin keluarga, HP rusak"></div>
        <button class="tombol penuh">Simpan koreksi</button>
    </form>

    <form method="post" action="{{ route('admin.kehadiran.pengaturan') }}" class="kartu">
        @csrf
        <div class="kartu-judul"><h3>Lokasi dan jam absen</h3></div>
        <div class="grid grid-2" style="gap:8px;margin:0">
            <div class="medan"><label for="lat">Garis lintang</label><input id="lat" name="masjid_lat" inputmode="decimal" value="{{ old('masjid_lat', $p['masjid_lat']) }}" required></div>
            <div class="medan"><label for="lng">Garis bujur</label><input id="lng" name="masjid_lng" inputmode="decimal" value="{{ old('masjid_lng', $p['masjid_lng']) }}" required></div>
        </div>
        <button type="button" class="tombol sekunder penuh" id="b-lokasi"><x-ikon n="lokasi" u="18" /> Pakai lokasi saya sekarang</button>
        <div class="bantuan" id="st-lokasi">Tekan saat Anda berdiri di masjid. @if($p['masjid_lat'] !== null)<a href="https://www.google.com/maps?q={{ $p['masjid_lat'] }},{{ $p['masjid_lng'] }}" target="_blank" rel="noopener">Cek titik di Google Maps</a>@endif</div>
        <div class="medan" style="margin-top:12px"><label for="rad">Radius (meter)</label><input type="number" id="rad" name="absen_radius" min="20" max="1000" value="{{ old('absen_radius', $p['absen_radius']) }}" required>
            <div class="bantuan">Saran 100 m. Terlalu kecil membuat absen gagal karena GPS HP meleset beberapa puluh meter.</div></div>
        <div class="grid grid-2" style="gap:8px;margin:0">
            <div class="medan"><label for="jm">Absen dibuka</label><input type="time" id="jm" name="absen_jam_mulai" value="{{ old('absen_jam_mulai', $p['absen_jam_mulai']) }}" required></div>
            <div class="medan"><label for="js">Absen ditutup</label><input type="time" id="js" name="absen_jam_selesai" value="{{ old('absen_jam_selesai', $p['absen_jam_selesai']) }}" required></div>
        </div>
        <button class="tombol penuh">Simpan pengaturan</button>
    </form>
</div>

<script>
(function () {
    document.querySelectorAll('.kalender-hadir .hr').forEach(b => b.addEventListener('click', () => {
        document.getElementById('k-u').value = b.dataset.u; document.getElementById('k-t').value = b.dataset.t;
        document.getElementById('f-koreksi').scrollIntoView({behavior: 'smooth'}); document.getElementById('k-c').focus();
    }));
    const bl = document.getElementById('b-lokasi'), st = document.getElementById('st-lokasi');
    bl.addEventListener('click', () => {
        if (!window.isSecureContext || !navigator.geolocation) { st.textContent = 'Lokasi tidak bisa dibaca. Situs harus dibuka lewat https.'; return; }
        st.textContent = 'Membaca lokasi...';
        navigator.geolocation.getCurrentPosition(p => {
            document.getElementById('lat').value = p.coords.latitude.toFixed(7); document.getElementById('lng').value = p.coords.longitude.toFixed(7);
            st.textContent = 'Lokasi terbaca (±' + Math.round(p.coords.accuracy) + ' m). Tekan Simpan pengaturan.';
        }, () => { st.textContent = 'Lokasi belum terbaca. Izinkan akses lokasi dan nyalakan GPS.'; }, {enableHighAccuracy: true, timeout: 20000, maximumAge: 0});
    });
})();
</script>
@endsection
