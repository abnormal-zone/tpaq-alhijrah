@extends('layouts.app', ['judul' => 'SPP'])
@php($F = \App\Support\Format::class)

@section('isi')
<h1>SPP</h1>
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
    <a class="tombol sekunder kecil" href="{{ route('spp.tunggakan') }}">Daftar tunggakan</a>
    <a class="tombol sekunder kecil" href="{{ route('spp.laporan') }}">Laporan pemasukan</a>
</div>

@if($libur)
    <p class="pesan info">{{ $F::bulan($bulanIni) }} ditandai bulan libur. Tidak ada tagihan bulan ini.</p>
@elseif(! $sudahDibuat)
    <div class="pesan info">
        Tagihan {{ $F::bulan($bulanIni) }} belum dibuat. Biasanya dibuat otomatis setiap tanggal 1.
        <form method="post" action="{{ route('spp.buat-tagihan') }}" style="margin-top:8px">@csrf<button class="tombol kecil">Buat tagihan bulan ini</button></form>
    </div>
@endif

<form method="get" class="baris-form" style="margin-bottom:12px">
    <div><label for="cari">Cari santri</label><input type="search" id="cari" name="cari" value="{{ $cari }}" placeholder="Ketik nama"></div>
    <button class="tombol">Cari</button>
</form>

<div class="kartu" style="padding:0">
<table>
    <thead><tr><th>Nama</th><th>Belum lunas</th><th></th></tr></thead>
    <tbody>
    @forelse($santri as $s)
        <tr>
            <td>{{ $s->nama }} @if($s->status === 'cuti')<span class="lencana">Cuti</span>@endif</td>
            <td>@if($s->belum_count)<span class="lencana merah">{{ $s->belum_count }} bulan</span>@else<span class="lencana hijau">Lunas</span>@endif</td>
            <td class="kanan"><a class="tombol kecil" href="{{ route('spp.santri', $s) }}">Bayar</a></td>
        </tr>
    @empty
        <tr><td colspan="3" class="abu">Tidak ada santri.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $santri->links('partials.paginasi') }}
@endsection
