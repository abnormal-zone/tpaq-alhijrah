@extends('layouts.app', ['judul' => 'Perkembangan'])

@section('isi')
<div class="kepala-halaman"><div><h1>Perkembangan belajar</h1><p>Catat bacaan, hafalan, dan catatan per santri. Dipakai untuk laporan ke orang tua.</p></div></div>
<div class="kartu tabel">
@forelse($kelompok as $k)
    <a class="baris-daftar" href="{{ route('perkembangan.form', $k) }}">
        <span class="lingkar" style="width:40px;height:40px;background:var(--hijau-muda);color:var(--hijau)"><x-ikon n="buku" u="18" /></span>
        <div class="isi"><strong>{{ $k->nama }}</strong><span>{{ $k->ustadz?->nama ?? 'Belum ada pengampu' }} · {{ $k->program }}</span></div>
        <x-ikon n="panah" u="18" c="panah" />
    </a>
@empty
    <div class="kosong">Tidak ada kelompok untuk Anda.</div>
@endforelse
</div>
@endsection
