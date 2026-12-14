@extends('layouts.wali', ['judul' => 'Pengumuman'])
@php($F = \App\Support\Format::class)

@section('isi')
<h1>Pengumuman</h1>
<div class="kartu" style="padding:0">
    @forelse($daftar as $p)
        <a class="baris-daftar" href="{{ route('wali.info.detail', $p) }}">
            <span class="lingkar"><x-ikon n="toa" u="18" /></span>
            <div class="isi"><strong>{{ $p->judul }}</strong>
                <span>{{ $F::tanggal($p->terbit_pada) }}@if($p->sasaran === 'wali') · Khusus wali santri @endif</span></div>
            <x-ikon n="panah" u="16" c="panah" />
        </a>
    @empty
        <div class="kosong">Belum ada pengumuman.</div>
    @endforelse
</div>
{{ $daftar->links('partials.paginasi') }}
@endsection
