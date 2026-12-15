@extends('layouts.wali', ['judul' => 'Tagihan SPP'])
@php($F = \App\Support\Format::class)

@section('isi')
<a class="kembali" href="{{ route('wali.beranda') }}"><x-ikon n="panah" u="16" /> Beranda</a>
<h1>Tagihan SPP</h1>
<div class="kartu total-besar">
    <span>Total tagihan</span>
    <strong class="{{ $belum->count() ? 'teks-merah' : 'teks-hijau' }}">{{ $F::rupiah($belum->sum('nominal')) }}</strong>
    <small>{{ $belum->count() ? $belum->count().' bulan belum lunas' : 'Semua SPP sudah lunas. Jazakumullahu khairan.' }}</small>
</div>

@foreach($belum->groupBy('santri_id') as $daftar)
    <h2 class="judul-bagian">{{ $daftar->first()->santri->nama }}</h2>
    <div class="kartu" style="padding:0">
        @foreach($daftar as $t)
            <div class="baris-daftar">
                <div class="isi"><strong>SPP {{ $F::bulan($t->bulan) }}</strong><span>{{ $F::rupiah($t->nominal) }}</span></div>
                <span class="lencana merah">Belum</span>
            </div>
        @endforeach
    </div>
@endforeach

@include('wali._info-bayar')
@if($tautanKonfirmasi)
    <a class="tombol penuh" href="{{ $tautanKonfirmasi }}" target="_blank" rel="noopener"><x-ikon n="whatsapp" u="18" /> Konfirmasi ke bendahara</a>
@endif
<p style="margin-top:14px"><a href="{{ route('wali.riwayat') }}">Lihat riwayat pembayaran</a></p>
@endsection
