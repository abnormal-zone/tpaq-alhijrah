@extends('layouts.wali', ['judul' => 'Beranda'])
@php($F = \App\Support\Format::class)

@section('isi')
<div class="salam">
    <h1>Assalamu'alaikum, {{ $wali->nama }}</h1>
    <p>{{ $F::tanggal(today(), true) }}</p>
</div>

<h2 class="judul-bagian">{{ $anak->count() > 1 ? 'Ananda ('.$anak->count().')' : 'Ananda' }}</h2>
@forelse($anak as $s)
    @php($k = $ringkas[$s->id])
    @php($kel = $s->keanggotaanAktif?->kelompok)
    <a class="kartu kartu-anak" href="{{ route('wali.anak', $s) }}">
        <div class="anak-kepala">
            @if($s->foto)
                <img class="foto-anak" src="{{ route('wali.foto', $s) }}" alt="" width="52" height="52">
            @else
                <span class="avatar besar">{{ $F::inisial($s->nama) }}</span>
            @endif
            <div class="isi">
                <strong>{{ $s->nama }}</strong>
                <span>{{ $kel ? $kel->nama : 'Belum masuk kelompok' }}@if($kel?->ustadz) · {{ $kel->ustadz->nama }}@endif</span>
                @if($s->status !== 'aktif')<span class="lencana kuning">{{ \App\Models\Santri::STATUS[$s->status] }}</span>@endif
            </div>
            <x-ikon n="panah" u="18" c="panah" />
        </div>
        <div class="anak-ringkas">
            <div><b>{{ $k['hadir'] }}</b><small>Hadir bulan ini</small></div>
            <div><b class="{{ $k['tidak_hadir'] ? 'teks-kuning' : '' }}">{{ $k['tidak_hadir'] }}</b><small>Izin/sakit/alpa</small></div>
            <div>
                @if($k['tunggakan'])
                    <b class="teks-merah">{{ $k['tunggakan'] }} bln</b><small>SPP belum lunas</small>
                @else
                    <b class="teks-hijau">Lunas</b><small>SPP</small>
                @endif
            </div>
        </div>
        @if($k['perkembangan'])
            <div class="anak-terakhir"><x-ikon n="buku" u="16" /> {{ $F::tanggal($k['perkembangan']->tanggal) }}:
                {{ collect([$k['perkembangan']->bacaan, $k['perkembangan']->hafalan])->filter()->implode(' · ') ?: $k['perkembangan']->catatan }}</div>
        @endif
    </a>
@empty
    <div class="kartu kosong">Belum ada santri yang terkait dengan akun ini. Hubungi admin TPAQ.</div>
@endforelse

<div class="kartu-judul" style="margin-top:22px">
    <h2 class="judul-bagian" style="margin:0">Pengumuman terbaru</h2>
    <a class="kecil" href="{{ route('wali.info') }}">Semua</a>
</div>
<div class="kartu tabel" style="padding:0">
    @forelse($info as $p)
        <a class="baris-daftar" href="{{ route('wali.info.detail', $p) }}">
            <span class="lingkar"><x-ikon n="toa" u="18" /></span>
            <div class="isi"><strong>{{ $p->judul }}</strong><span>{{ $F::tanggal($p->terbit_pada) }}</span></div>
            <x-ikon n="panah" u="16" c="panah" />
        </a>
    @empty
        <div class="kosong">Belum ada pengumuman.</div>
    @endforelse
</div>
@endsection
