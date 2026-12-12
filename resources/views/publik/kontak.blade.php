@extends('layouts.publik', ['judul' => 'Kontak dan FAQ'])

@section('isi')
<h1>{{ $kontak->judul }}</h1>
<div class="kartu konten-halaman">
    @if(trim((string) $kontak->isi) !== '') {!! $kontak->isiHtml() !!} @else <p class="abu">Informasi kontak sedang disiapkan.</p> @endif
</div>

<h2>{{ $faq->judul }}</h2>
<div class="kartu konten-halaman">
    @if(trim((string) $faq->isi) !== '') {!! $faq->isiHtml() !!} @else <p class="abu">Belum ada pertanyaan umum.</p> @endif
</div>
@endsection
