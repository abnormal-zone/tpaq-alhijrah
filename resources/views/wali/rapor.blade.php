@extends('layouts.wali', ['judul' => 'Rapor'])
@php($F = \App\Support\Format::class)

@section('isi')
<a class="kembali" href="{{ route('wali.beranda') }}"><x-ikon n="panah" u="16" /> Beranda</a>
<h1>Rapor {{ $anak?->nama }}</h1>
<div class="pesan info"><x-ikon n="rapor" /> <div>Rapor digital per semester sedang disiapkan. Sementara ini, berikut ringkasan kehadiran dan catatan ustadz.</div></div>

<h2 class="judul-bagian">Kehadiran 6 bulan terakhir</h2>
<div class="kartu" style="padding:0">
    @forelse($rekap as $r)
        @php($persen = $r['sesi'] ? round($r['hadir'] / $r['sesi'] * 100) : 0)
        <div class="baris-daftar">
            <div class="isi"><strong>{{ $F::bulan($r['bulan']) }}</strong><span>Hadir {{ $r['hadir'] }} dari {{ $r['sesi'] }} pertemuan</span>
                <div class="progres" style="margin-top:6px"><span style="width:{{ $persen }}%"></span></div></div>
            <b class="{{ $persen >= 80 ? 'teks-hijau' : 'teks-kuning' }}">{{ $persen }}%</b>
        </div>
    @empty
        <div class="kosong">Belum ada data absensi.</div>
    @endforelse
</div>

<h2 class="judul-bagian">Catatan ustadz terakhir</h2>
@forelse($catatan as $p)
    <div class="kartu catatan-perkembangan">
        <div class="kecil abu">{{ $F::tanggal($p->tanggal, true) }}</div>
        @if($p->bacaan)<div><span class="label-kecil">Bacaan</span> {{ $p->bacaan }}</div>@endif
        @if($p->hafalan)<div><span class="label-kecil">Hafalan</span> {{ $p->hafalan }}</div>@endif
        @if($p->catatan)<div><span class="label-kecil">Catatan</span> {{ $p->catatan }}</div>@endif
    </div>
@empty
    <div class="kartu kosong">Belum ada catatan.</div>
@endforelse
@if($anak)<a href="{{ route('wali.anak', [$anak, 'tab' => 'perkembangan']) }}">Semua catatan perkembangan</a>@endif
@endsection
