@extends('layouts.wali', ['judul' => 'Riwayat Pembayaran'])
@php($F = \App\Support\Format::class)

@section('isi')
<a class="kembali" href="{{ route('wali.beranda') }}"><x-ikon n="panah" u="16" /> Beranda</a>
<h1>Riwayat Pembayaran</h1>
<div class="kartu" style="padding:0">
    @forelse($daftar as $p)
        <div class="baris-daftar">
            <span class="lingkar hijau"><x-ikon n="centang" u="18" /></span>
            <div class="isi"><strong>{{ $F::rupiah($p->jumlah) }} · {{ $p->santri->nama }}</strong>
                <span>{{ $F::tanggal($p->tanggal) }} · {{ ucfirst($p->cara_bayar) }} · SPP {{ $p->tagihan->map(fn ($t) => $F::bulan($t->bulan))->implode(', ') }}</span></div>
        </div>
    @empty
        <div class="kosong">Belum ada pembayaran yang tercatat.</div>
    @endforelse
</div>
<p class="kecil abu">Pembayaran tercatat setelah diterima dan dicatat bendahara.</p>
@endsection
