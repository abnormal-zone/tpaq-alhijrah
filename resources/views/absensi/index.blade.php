@extends('layouts.app', ['judul' => 'Absensi'])

@section('isi')
<div class="kepala-halaman"><div><h1>Absensi</h1><p>{{ \App\Support\Format::tanggal(today(), true) }}</p></div></div>
<div class="kartu tabel">
@forelse($kelompok as $k)
    @php($sudahIsi = in_array($k->id, $sudah))
    <div class="baris-daftar" style="flex-wrap:wrap">
        <span class="lingkar" style="width:40px;height:40px;background:{{ $sudahIsi ? 'var(--hijau-muda)' : 'var(--emas-muda)' }};color:{{ $sudahIsi ? 'var(--hijau)' : '#8a6a00' }}"><x-ikon :n="$sudahIsi ? 'centang' : 'jam'" u="18" /></span>
        <div class="isi">
            <strong>{{ $k->nama }}</strong>
            <span>{{ $k->ustadz?->nama ?? 'Belum ada pengampu' }} · {{ $k->program }}</span>
        </div>
        <div style="display:flex;gap:6px">
            <a class="tombol kecil sekunder" href="{{ route('absensi.rekap.kelompok', $k) }}" title="Rekap"><x-ikon n="grafik" u="16" /></a>
            <a class="tombol kecil {{ $sudahIsi ? 'sekunder' : '' }}" href="{{ route('absensi.form', $k) }}">{{ $sudahIsi ? 'Lihat' : 'Isi' }}</a>
        </div>
    </div>
@empty
    <div class="kosong">Tidak ada kelompok untuk Anda.</div>
@endforelse
</div>
@endsection
