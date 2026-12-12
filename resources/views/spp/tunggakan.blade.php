@extends('layouts.app', ['judul' => 'Tunggakan SPP'])
@php($F = \App\Support\Format::class)

@section('isi')
<h1>Tunggakan SPP</h1>
<p class="abu">{{ $baris->count() }} santri · total {{ $F::rupiah($baris->sum('total')) }}</p>
<p><a class="tombol sekunder kecil" href="{{ route('spp.tunggakan', ['unduh' => 1]) }}">Unduh Excel</a></p>
<div class="kartu tabel-gulir" style="padding:0">
<table>
    <thead><tr><th>Nama</th><th>Bulan</th><th>Total</th><th>Wali</th></tr></thead>
    <tbody>
    @forelse($baris as $s)
        <tr>
            <td><a href="{{ route('spp.santri', $s) }}">{{ $s->nama }}</a>
                <div class="kecil abu">{{ $s->keanggotaanAktif?->kelompok?->nama }} @if($s->status !== 'aktif')· {{ \App\Models\Santri::STATUS[$s->status] }}@endif</div></td>
            <td><span class="lencana merah">{{ $s->jumlah_bulan }}</span>
                <div class="kecil abu">{{ $s->tagihan->map->nama_bulan->implode(', ') }}</div></td>
            <td>{{ $F::rupiah($s->total) }}</td>
            <td class="kecil">{{ $s->nama_wali }}<br>{{ $s->wa_wali }}</td>
        </tr>
    @empty
        <tr><td colspan="4" class="abu">Tidak ada tunggakan. Alhamdulillah.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
