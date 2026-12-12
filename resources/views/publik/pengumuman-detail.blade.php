@extends('layouts.publik', ['judul' => $p->judul])

@section('isi')
<p><a href="{{ route('pengumuman') }}">Semua pengumuman</a></p>
<article class="kartu">
    <h1>{{ $p->judul }}</h1>
    <div class="kecil abu" style="margin-bottom:12px">{{ \App\Support\Format::tanggal($p->terbit_pada, true) }}</div>
    @if($p->gambar)
        <p><img src="{{ route('pengumuman.gambar', $p) }}" alt="" loading="lazy"></p>
    @endif
    <div class="konten-halaman">{!! \Illuminate\Support\Str::markdown($p->isi, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
</article>
@endsection
