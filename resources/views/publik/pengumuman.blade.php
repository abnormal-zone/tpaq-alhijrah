@extends('layouts.publik', ['judul' => 'Pengumuman'])
@php($F = \App\Support\Format::class)

@section('hero')
<section class="judul-halaman"><div class="wadah"><h1>Pengumuman</h1><p>Kabar terbaru dari TPAQ Al-Hijrah.</p></div></section>
@endsection

@section('isi')
<div class="sempit" style="margin:0 auto">
    @forelse($daftar as $p)
        <a class="kartu-berita" href="{{ route('pengumuman.detail', $p) }}">
            <div class="tgl-kotak"><b>{{ $p->terbit_pada->day }}</b><small>{{ substr($F::BULAN[$p->terbit_pada->month], 0, 3) }}</small></div>
            <div>
                <h3>{{ $p->judul }}</h3>
                <p>{{ \Illuminate\Support\Str::limit(strip_tags($p->isi), 160) }}</p>
            </div>
        </a>
    @empty
        <div class="kartu kosong"><span class="lingkar"><x-ikon n="toa" /></span>Belum ada pengumuman.</div>
    @endforelse
    {{ $daftar->links('partials.paginasi') }}

    <h2>Galeri</h2>
    <div class="kartu kosong"><span class="lingkar"><x-ikon n="situs" /></span>Galeri kegiatan akan ditampilkan di sini pada tahap berikutnya.</div>
</div>
@endsection
