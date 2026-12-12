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
            <div><h2>Daftar online</h2><p>Isi formulir langsung dari HP. Sekitar 5 menit, tanpa perlu mencetak.</p></div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a class="tombol emas" href="{{ route('daftar') }}"><x-ikon n="dokumen" u="18" /> Isi formulir online</a>
                <a class="tombol transparan" href="{{ route('tata-tertib') }}">Tata tertib santri</a>
            </div>
        </div>
    @endif
</div>
@endsection
