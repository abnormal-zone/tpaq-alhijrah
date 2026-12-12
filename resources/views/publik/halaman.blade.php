@extends('layouts.publik', ['judul' => $halaman->judul])

@section('isi')
<h1>{{ $halaman->judul }}</h1>
<div class="kartu konten-halaman">
    @if(trim((string) $halaman->isi) !== '')
        {!! $halaman->isiHtml() !!}
    @else
        <p class="abu">Isi halaman ini sedang disiapkan.</p>
    @endif
</div>
@if($halaman->slug === 'pendaftaran')
    <p class="abu kecil">Formulir pendaftaran online akan tersedia pada tahap berikutnya. Untuk saat ini, silakan hubungi kami lewat halaman <a href="{{ route('kontak') }}">Kontak</a>.</p>
@endif
@endsection
