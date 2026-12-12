@extends('layouts.publik', ['judul' => $halaman->judul])

@section('hero')
<section class="judul-halaman"><div class="wadah"><h1>{{ $halaman->judul }}</h1></div></section>
@endsection

@section('isi')
<div class="sempit" style="margin:0 auto">
    <div class="kartu konten-halaman">
        @if(trim((string) $halaman->isi) !== '')
            {!! $halaman->isiHtml() !!}
        @else
            <p class="abu">Isi halaman ini sedang disiapkan.</p>
        @endif
    </div>
    @if($halaman->slug === 'pendaftaran')
        <div class="pesan info"><x-ikon n="dokumen" /> <div>Formulir pendaftaran online akan tersedia pada tahap berikutnya. Untuk saat ini, silakan <a href="{{ route('kontak') }}">hubungi kami</a>.</div></div>
    @endif
</div>
@endsection
