@extends('layouts.app', ['judul' => 'SPP'])
@php($F = \App\Support\Format::class)

@section('isi')
@include('partials.tab-keuangan')
<div class="kepala-halaman">
    <div><h1>SPP</h1><p>Pilih santri untuk mencatat pembayaran. Batas bayar tanggal {{ config('tpaq.batas_bayar_spp') }} setiap bulan.</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="tombol sekunder kecil" href="{{ route('spp.tunggakan') }}"><x-ikon n="peringatan" u="16" /> Tunggakan</a>
        <a class="tombol sekunder kecil" href="{{ route('spp.laporan') }}"><x-ikon n="grafik" u="16" /> Laporan</a>
    </div>
</div>

@if($libur)
    <div class="pesan info"><x-ikon n="libur" /> <div>{{ $F::bulan($bulanIni) }} ditandai bulan libur. Tidak ada tagihan bulan ini.</div></div>
@elseif(! $sudahDibuat)
    <div class="pesan info"><x-ikon n="peringatan" />
        <div>Tagihan {{ $F::bulan($bulanIni) }} belum dibuat. Biasanya dibuat otomatis setiap tanggal 1.
            <form method="post" action="{{ route('spp.buat-tagihan') }}" style="margin-top:8px">@csrf<button class="tombol kecil">Buat tagihan bulan ini</button></form>
        </div>
    </div>
@endif

<form method="get" style="margin-bottom:12px">
    <div class="cari-kotak"><x-ikon n="cari" u="18" /><input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama santri" aria-label="Cari nama santri"></div>
</form>

<div class="kartu tabel">
    @forelse($santri as $s)
        <a class="baris-daftar" href="{{ route('spp.santri', $s) }}">
            <span class="avatar {{ $s->jenis_kelamin === 'P' ? 'p' : '' }}">{{ $F::inisial($s->nama) }}</span>
            <div class="isi"><strong>{{ $s->nama }}</strong>
                <span>@if($s->belum_count)<span class="lencana merah">{{ $s->belum_count }} bulan belum lunas</span>@else<span class="lencana hijau">Lunas</span>@endif
                    @if($s->status === 'cuti') <span class="lencana">Cuti</span>@endif</span>
            </div>
            <x-ikon n="panah" u="18" c="panah" />
        </a>
    @empty
        <div class="kosong">Tidak ada santri.</div>
    @endforelse
</div>
{{ $santri->links('partials.paginasi') }}
@endsection
