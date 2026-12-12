@extends('layouts.app', ['judul' => 'Pembayaran #'.$p->id])
@php($F = \App\Support\Format::class)

@section('isi')
<a class="kembali" href="{{ route('spp.santri', $p->santri) }}"><x-ikon n="panah" u="16" /> {{ $p->santri->nama }}</a>
<h1>Pembayaran #{{ $p->id }}</h1>
@if($p->dibatalkan)
    <div class="pesan galat">
        Dibatalkan oleh {{ $p->pembatal?->nama }} pada {{ $F::tanggal($p->dibatalkan_pada) }}.<br>
        Alasan: {{ $p->alasan_batal }}
    </div>
@endif
<div class="kartu">
    <table>
        <tr><th>Santri</th><td>{{ $p->santri->nama }}</td></tr>
        <tr><th>Jumlah</th><td>{{ $F::rupiah($p->jumlah) }}</td></tr>
        <tr><th>Bulan</th><td>{{ $p->tagihan->map->nama_bulan->implode(', ') }}</td></tr>
        <tr><th>Tanggal bayar</th><td>{{ $F::tanggal($p->tanggal, true) }}</td></tr>
        <tr><th>Cara bayar</th><td>{{ ucfirst($p->cara_bayar) }}</td></tr>
        <tr><th>Dicatat oleh</th><td>{{ $p->pencatat?->nama }} · {{ $p->created_at->format('d/m/Y H.i') }}</td></tr>
    </table>
    @if($p->bukti)
        <p style="margin-top:12px"><img src="{{ route('spp.bukti', $p) }}" alt="Bukti pembayaran" loading="lazy"></p>
    @endif
</div>

@unless($p->dibatalkan)
<details class="kartu">
    <summary>Batalkan pembayaran ini</summary>
    <p class="kecil abu" style="margin-top:8px">Pembayaran tidak dihapus. Statusnya menjadi Dibatalkan dan bulan terkait kembali Belum lunas. Tercatat di log audit.</p>
    <form method="post" action="{{ route('spp.batal', $p) }}" onsubmit="return confirm('Batalkan pembayaran ini?')">@csrf
        <div class="medan"><label for="alasan">Alasan pembatalan</label><input type="text" id="alasan" name="alasan" required minlength="5" maxlength="255" placeholder="Contoh: salah pilih santri"></div>
        <button class="tombol bahaya">Batalkan pembayaran</button>
    </form>
</details>
@endunless
@endsection
