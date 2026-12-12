@extends('layouts.publik', ['judul' => $p->judul])

@section('isi')
<div class="sempit" style="margin:0 auto">
    <a class="kembali" href="{{ route('pengumuman') }}"><x-ikon n="panah" u="16" /> Semua pengumuman</a>
    <article class="kartu" style="padding:24px">
        <div class="lencana hijau" style="margin-bottom:10px"><x-ikon n="kalender" u="14" /> {{ \App\Support\Format::tanggal($p->terbit_pada, true) }}</div>
        <h1>{{ $p->judul }}</h1>
        @if($p->gambar)
            <p><img src="{{ route('pengumuman.gambar', $p) }}" alt="" loading="lazy"></p>
        @endif
        <div class="konten-halaman">{!! \Illuminate\Support\Str::markdown($p->isi, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
    </article>
</div>
@endsection
