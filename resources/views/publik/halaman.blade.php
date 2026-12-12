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
        <div class="ajakan" style="margin-top:4px">
            <div><h2>Formulir pendaftaran</h2><p>Unduh, cetak, isi, lalu serahkan bersama fotokopi akte, KK, dan foto 2x3.</p></div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a class="tombol emas" href="/berkas/formulir-pendaftaran-tpaq-al-hijrah.docx" download><x-ikon n="unduh" u="18" /> Unduh formulir (Word)</a>
                <a class="tombol transparan" href="{{ route('tata-tertib') }}">Tata tertib santri</a>
            </div>
        </div>
    @endif
</div>
@endsection
