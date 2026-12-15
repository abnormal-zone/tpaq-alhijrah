@extends('layouts.wali', ['judul' => $p->judul])

@section('isi')
<a class="kembali" href="{{ route('wali.info') }}"><x-ikon n="panah" u="16" /> Pengumuman</a>
<article class="kartu">
    @if($p->sasaran === 'wali')<span class="lencana biru">Khusus wali santri</span>@endif
    <h1 style="margin-top:8px">{{ $p->judul }}</h1>
    <div class="kecil abu" style="margin-bottom:12px">{{ \App\Support\Format::tanggal($p->terbit_pada, true) }}</div>
    @if($p->gambar)<p><img src="{{ route('pengumuman.gambar', $p) }}" alt="" loading="lazy"></p>@endif
    <div class="konten-halaman">{!! \Illuminate\Support\Str::markdown($p->isi, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
</article>
@endsection
