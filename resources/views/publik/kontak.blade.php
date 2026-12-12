@extends('layouts.publik', ['judul' => 'Kontak dan FAQ'])

@section('hero')
<section class="judul-halaman"><div class="wadah"><h1>Kontak dan FAQ</h1><p>Ada pertanyaan? Kami siap membantu.</p></div></section>
@endsection

@section('isi')
<div class="grid grid-2" style="align-items:start">
    <div class="kartu">
        <div class="kartu-judul"><h2>{{ $kontak->judul }}</h2><span class="lingkar" style="background:var(--hijau-muda);color:var(--hijau)"><x-ikon n="telepon" /></span></div>
        <div class="konten-halaman">
            @if(trim((string) $kontak->isi) !== '') {!! $kontak->isiHtml() !!} @else <p class="abu">Informasi kontak sedang disiapkan.</p> @endif
        </div>
    </div>
    <div class="kartu">
        <div class="kartu-judul"><h2>{{ $faq->judul }}</h2><span class="lingkar" style="background:var(--emas-muda);color:#8a6a00"><x-ikon n="dokumen" /></span></div>
        <div class="konten-halaman">
            @if(trim((string) $faq->isi) !== '') {!! $faq->isiHtml() !!} @else <p class="abu">Belum ada pertanyaan umum.</p> @endif
        </div>
    </div>
</div>
@endsection
