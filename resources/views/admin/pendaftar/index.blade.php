@extends('layouts.app', ['judul' => 'Pendaftar'])
@php($F = \App\Support\Format::class)

@section('isi')
<div class="kepala-halaman">
    <div><h1>Pendaftar</h1><p>Pendaftaran dari formulir online di situs.</p></div>
    <a class="tombol sekunder kecil" href="{{ route('daftar') }}" target="_blank"><x-ikon n="situs" u="16" /> Lihat formulir</a>
</div>
<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px">
    @foreach(\App\Models\Pendaftar::STATUS as $k => $l)
        <a href="{{ route('admin.pendaftar.index', ['status' => $k]) }}" class="tombol kecil {{ $status === $k ? '' : 'sekunder' }}">{{ $l }} <span class="lencana" style="margin-left:2px">{{ $jumlah[$k] ?? 0 }}</span></a>
    @endforeach
</div>
<div class="kartu tabel">
    @forelse($daftar as $p)
        <a class="baris-daftar" href="{{ route('admin.pendaftar.show', $p) }}">
            <span class="avatar {{ $p->jenis_kelamin === 'P' ? 'p' : '' }}">{{ $F::inisial($p->nama) }}</span>
            <div class="isi"><strong>{{ $p->nama }}</strong>
                <span>{{ $p->tanggal_lahir ? $F::tanggal($p->tanggal_lahir) : 'Tgl lahir -' }} · Wali: {{ $p->nama_ayah ?: ($p->nama_ibu ?: ($p->nama_wali ?: '-')) }} · Masuk {{ $F::tanggal($p->created_at) }}</span>
            </div>
            <x-ikon n="panah" u="18" c="panah" />
        </a>
    @empty
        <div class="kosong"><span class="lingkar"><x-ikon n="dokumen" /></span>Tidak ada pendaftar {{ strtolower(\App\Models\Pendaftar::STATUS[$status]) }}.</div>
    @endforelse
</div>
{{ $daftar->links('partials.paginasi') }}
@endsection
