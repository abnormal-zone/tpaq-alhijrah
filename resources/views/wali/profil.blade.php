@extends('layouts.wali', ['judul' => 'Profil'])
@php($F = \App\Support\Format::class)

@section('atas')
<div class="profil-pita">
    <span class="avatar besar">{{ $F::inisial($wali->nama) }}</span>
    <strong>{{ $wali->nama }}</strong>
    <span>{{ $wali->no_tampil }}</span>
</div>
@endsection

@section('isi')
@foreach($anak as $s)
    @php($kel = $s->keanggotaanAktif?->kelompok)
    <div class="kartu">
        <div class="anak-kepala" style="margin-bottom:10px">
            @if($s->foto)<img class="foto-anak" src="{{ route('wali.foto', $s) }}" alt="" width="52" height="52">@else<span class="avatar besar">{{ $F::inisial($s->nama) }}</span>@endif
            <div class="isi"><strong>{{ $s->nama }}</strong><span>{{ \App\Models\Santri::STATUS[$s->status] ?? $s->status }}</span></div>
        </div>
        <dl class="data-anak">
            <dt>Program</dt><dd>{{ $kel?->program ?? '-' }}</dd>
            <dt>Kelompok</dt><dd>{{ $kel?->nama ?? '-' }}</dd>
            <dt>Pengajar</dt><dd>{{ $kel?->ustadz?->nama ?? '-' }}</dd>
            <dt>Masuk</dt><dd>{{ $F::tanggal($s->tanggal_masuk) }}</dd>
        </dl>
        <a class="kecil" href="{{ route('wali.anak', [$s, 'tab' => 'profil']) }}" style="display:inline-block;margin-top:10px">Data lengkap</a>
    </div>
@endforeach

@include('wali._info-bayar')

<div class="tombol-tumpuk">
    @if($info['wa'])
        <a class="tombol biru penuh" href="{{ \App\Services\PortalWali::tautanWa($info['wa'], "Assalamu'alaikum. Saya {$wali->nama} ({$wali->no_tampil}), mohon perbaikan data: ") }}" target="_blank" rel="noopener">Ajukan perbaikan data</a>
    @endif
    <a class="tombol emas penuh" href="{{ route('wali.password') }}">Ubah password</a>
    <form method="post" action="{{ route('wali.keluar') }}" onsubmit="return confirm('Keluar dari portal wali?')">
        @csrf
        <button class="tombol bahaya penuh">Keluar</button>
    </form>
</div>
@endsection
