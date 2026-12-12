@extends('layouts.app', ['judul' => 'Rekap '.$santri->nama])
@php($F = \App\Support\Format::class)

@section('isi')
<h1>{{ $santri->nama }}</h1>
<form method="get" class="baris-form" style="margin-bottom:12px">
    <div><label for="bulan">Bulan</label><input type="month" id="bulan" name="bulan" value="{{ $bulan }}"></div>
    <button class="tombol sekunder">Tampilkan</button>
</form>
<div class="grid grid-3" style="grid-template-columns:repeat(4,1fr)">
    @foreach(\App\Models\Absensi::STATUS as $k => $l)
        <div class="kartu tengah"><div class="angka">{{ $hitung[$k] ?? 0 }}</div>{{ $l }}</div>
    @endforeach
</div>
<div class="kartu" style="padding:0">
<table>
    <thead><tr><th>Tanggal</th><th>Kelompok</th><th>Status</th><th>Catatan</th></tr></thead>
    <tbody>
    @forelse($daftar as $a)
        <tr>
            <td>{{ $F::tanggal($a->sesi->tanggal, true) }}</td>
            <td>{{ $a->sesi->kelompok->nama }}</td>
            <td>{{ \App\Models\Absensi::STATUS[$a->status] }}</td>
            <td>{{ $a->catatan }}</td>
        </tr>
    @empty
        <tr><td colspan="4" class="abu">Belum ada data bulan ini.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
