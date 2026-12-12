@extends('layouts.publik')

@section('hero')
<section class="hero">
    <div class="wadah">
        <h1>{{ config('tpaq.nama') }}</h1>
        <p>Belajar akhlak, fiqh dasar, dan baca tulis Al-Qur'an. Untuk {{ config('tpaq.jenjang') }}.</p>
        <a class="tombol sekunder" href="{{ route('pendaftaran') }}">Cara mendaftar</a>
    </div>
</section>
@endsection

@section('isi')
@if(trim((string) $halaman->isi) !== '')
    <div class="kartu konten-halaman">{!! $halaman->isiHtml() !!}</div>
@endif

<h2>Program</h2>
<div class="grid grid-3">
    @foreach(config('tpaq.program') as $program)
        <div class="kartu"><strong>{{ $program }}</strong></div>
    @endforeach
</div>

<h2>Jadwal</h2>
<div class="kartu">
    <p><strong>{{ config('tpaq.jadwal') }}.</strong></p>
    <p class="abu">Peserta: {{ config('tpaq.jenjang') }}.</p>
</div>

<h2>Pengumuman terbaru</h2>
@forelse($pengumuman as $p)
    <div class="kartu">
        <a href="{{ route('pengumuman.detail', $p) }}"><strong>{{ $p->judul }}</strong></a>
        <div class="kecil abu">{{ \App\Support\Format::tanggal($p->terbit_pada) }}</div>
    </div>
@empty
    <p class="abu">Belum ada pengumuman.</p>
@endforelse
@if($pengumuman->count())
    <a href="{{ route('pengumuman') }}">Lihat semua pengumuman</a>
@endif
@endsection
