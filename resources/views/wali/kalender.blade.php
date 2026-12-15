@extends('layouts.wali', ['judul' => 'Kalender Belajar'])
@php($F = \App\Support\Format::class)

@section('isi')
<a class="kembali" href="{{ route('wali.beranda') }}"><x-ikon n="panah" u="16" /> Beranda</a>
<h1>Kalender Belajar</h1>
<p class="abu kecil">{{ config('tpaq.jadwal') }}. Santri datang pukul 16.50 WITA.</p>

<div class="bulan-geser">
    <a class="tombol kecil sekunder" href="{{ route('wali.kalender', ['bulan' => $sebelum]) }}" aria-label="Bulan sebelumnya">&lsaquo;</a>
    <strong>{{ $F::bulan($bulan) }}</strong>
    <a class="tombol kecil sekunder" href="{{ route('wali.kalender', ['bulan' => $sesudah]) }}" aria-label="Bulan berikutnya">&rsaquo;</a>
</div>
@if($libur)
    <div class="pesan info"><x-ikon n="libur" /> <div><strong>Bulan libur</strong>@if($libur->keterangan): {{ $libur->keterangan }}@endif. Tidak ada kegiatan belajar dan SPP tidak ditagih.</div></div>
@endif

<div class="kartu kalender">
    @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h)<div class="hari-kepala">{{ $h }}</div>@endforeach
    @for($i = 1; $i < $awal->dayOfWeekIso; $i++)<div></div>@endfor
    @for($d = $awal->copy(); $d->month === $awal->month; $d->addDay())
        @php($a = $absen->get($d->toDateString()))
        @php($belajar = ! $libur && $d->dayOfWeekIso <= 5)
        <div class="tgl {{ $belajar ? 'belajar' : 'tutup' }} {{ $d->isToday() ? 'hari-ini' : '' }}">
            <span>{{ $d->day }}</span>
            @if($a)<i class="status-absen kecil s-{{ strtolower($a->status) }}" title="{{ \App\Models\Absensi::STATUS[$a->status] }}">{{ $a->status }}</i>@endif
        </div>
    @endfor
</div>
<div class="legenda kecil abu" style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:14px">
    <span><i class="kotak-legenda belajar"></i>Hari belajar</span>
    @if($anak)<span>Huruf = absensi {{ \Illuminate\Support\Str::words($anak->nama, 1, '') }}: H hadir, I izin, S sakit, A alpa</span>@endif
</div>

@if($liburMendatang->count())
    <h2 class="judul-bagian">Libur mendatang</h2>
    <div class="kartu" style="padding:0">
        @foreach($liburMendatang as $l)
            <div class="baris-daftar"><span class="lingkar"><x-ikon n="libur" u="18" /></span>
                <div class="isi"><strong>{{ $F::bulan($l->bulan) }}</strong><span>{{ $l->keterangan ?: 'Libur penuh' }}</span></div></div>
        @endforeach
    </div>
@endif
<p class="kecil abu">Libur sebagian bulan dan acara khusus diumumkan di menu Informasi.</p>
@endsection
