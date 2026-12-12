@extends('layouts.publik', ['judul' => 'Pengumuman'])

@section('isi')
<h1>Pengumuman</h1>
@forelse($daftar as $p)
    <div class="kartu">
        <a href="{{ route('pengumuman.detail', $p) }}"><strong>{{ $p->judul }}</strong></a>
        <div class="kecil abu">{{ \App\Support\Format::tanggal($p->terbit_pada) }}</div>
        <p style="margin-top:6px">{{ \Illuminate\Support\Str::limit(strip_tags($p->isi), 160) }}</p>
    </div>
@empty
    <p class="abu">Belum ada pengumuman.</p>
@endforelse
{{ $daftar->links('partials.paginasi') }}

<h2>Galeri</h2>
<p class="abu">Galeri kegiatan akan ditampilkan di sini pada tahap berikutnya.</p>
@endsection
