@extends('layouts.wali', ['judul' => 'Beranda'])
@php($F = \App\Support\Format::class)
@php($kel = $anak?->keanggotaanAktif?->kelompok)

@section('atas')
<div class="kartu-tagihan">
    <span class="lingkar-tagihan"><x-ikon n="struk" u="24" /></span>
    <div class="isi">
        <span>Total Tagihan</span>
        <strong class="{{ $totalTagihan ? 'teks-merah' : 'teks-hijau' }}">{{ $F::rupiah($totalTagihan) }}</strong>
        @if($jumlahBulan)<small>{{ $jumlahBulan }} bulan SPP belum lunas</small>@else<small>Semua SPP lunas</small>@endif
    </div>
    <a class="tombol kecil gelap" href="{{ route('wali.tagihan') }}">Detail</a>
</div>
@endsection

@section('isi')
{{-- Slide gambar dari pengumuman. Tanpa gambar: satu kartu salam. --}}
<div class="slide" aria-label="Sorotan">
    <div class="slide-item salam-slide">
        <span class="arab-kecil">السَّلَامُ عَلَيْكُمْ</span>
        <strong>{{ $wali->nama }}</strong>
        <span>{{ $F::tanggal(today(), true) }} · {{ config('tpaq.jadwal') }}</span>
    </div>
    @foreach($slide as $p)
        <a class="slide-item" href="{{ route('wali.info.detail', $p) }}">
            <img src="{{ route('pengumuman.gambar', $p) }}" alt="" loading="lazy">
            <span class="slide-judul">{{ $p->judul }}</span>
        </a>
    @endforeach
</div>

@if($semua->count() > 1)
    <div class="pilih-anak-chip" role="tablist" aria-label="Pilih ananda">
        @foreach($semua as $s)
            <a href="{{ route('wali.beranda', ['anak' => $s->id]) }}" class="{{ $anak?->id === $s->id ? 'aktif' : '' }}" @if($anak?->id === $s->id) aria-current="true" @endif>{{ \Illuminate\Support\Str::words($s->nama, 2, '') }}</a>
        @endforeach
    </div>
@endif

@if($anak)
    <a class="kartu kartu-anak" href="{{ route('wali.anak', [$anak, 'tab' => 'profil']) }}">
        <div class="anak-kepala">
            @if($anak->foto)
                <img class="foto-anak" src="{{ route('wali.foto', $anak) }}" alt="" width="52" height="52">
            @else
                <span class="avatar besar">{{ $F::inisial($anak->nama) }}</span>
            @endif
            <div class="isi">
                <strong>{{ $anak->nama }}</strong>
                <span>{{ $kel ? $kel->nama : 'Belum masuk kelompok' }}@if($kel?->ustadz) · {{ $kel->ustadz->nama }}@endif</span>
                @if($anak->status !== 'aktif')<span class="lencana kuning">{{ \App\Models\Santri::STATUS[$anak->status] }}</span>@endif
            </div>
            <x-ikon n="panah" u="18" c="panah" />
        </div>
        <div class="anak-ringkas">
            <div><b>{{ $ringkas['hadir'] }}</b><small>Hadir bulan ini</small></div>
            <div><b class="{{ $ringkas['tidak_hadir'] ? 'teks-kuning' : '' }}">{{ $ringkas['tidak_hadir'] }}</b><small>Izin/sakit/alpa</small></div>
            <div>@if($ringkas['tunggakan'])<b class="teks-merah">{{ $ringkas['tunggakan'] }} bln</b><small>SPP belum lunas</small>@else<b class="teks-hijau">Lunas</b><small>SPP</small>@endif</div>
        </div>
        @if($ringkas['perkembangan'])
            <div class="anak-terakhir"><x-ikon n="buku" u="16" /> {{ $F::tanggal($ringkas['perkembangan']->tanggal) }}:
                {{ collect([$ringkas['perkembangan']->bacaan, $ringkas['perkembangan']->hafalan])->filter()->implode(' · ') ?: $ringkas['perkembangan']->catatan }}</div>
        @endif
    </a>

    <h2 class="judul-bagian">Layanan Aplikasi</h2>
    <div class="kartu layanan">
        <a href="{{ route('wali.tagihan') }}"><span><x-ikon n="struk" u="24" /></span>Tagihan SPP</a>
        <a href="{{ route('wali.riwayat') }}"><span><x-ikon n="riwayat-bayar" u="24" /></span>Riwayat Pembayaran</a>
        <a href="{{ route('wali.anak', [$anak, 'tab' => 'absensi']) }}"><span><x-ikon n="centang-kotak" u="24" /></span>Absensi</a>
        <a href="{{ route('wali.anak', [$anak, 'tab' => 'perkembangan']) }}"><span><x-ikon n="buku" u="24" /></span>Perkembangan Belajar</a>
        <a href="{{ route('wali.kalender') }}"><span><x-ikon n="kalender" u="24" /></span>Kalender Belajar</a>
        <a href="{{ route('wali.rapor') }}"><span><x-ikon n="rapor" u="24" /></span>Rapor</a>
    </div>
@else
    <div class="kartu kosong">Belum ada santri yang terkait dengan akun ini. Hubungi admin TPAQ.</div>
@endif

<div class="kartu-judul" style="margin-top:22px">
    <h2 class="judul-bagian" style="margin:0">Informasi terbaru</h2>
    <a class="kecil" href="{{ route('wali.info') }}">Semua</a>
</div>
<div class="kartu" style="padding:0">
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
