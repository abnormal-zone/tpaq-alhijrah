@extends('layouts.app', ['judul' => 'Laporan SPP '.$tahun])
@php($F = \App\Support\Format::class)

@section('isi')
<h1>Laporan SPP {{ $tahun }}</h1>
<form method="get" class="baris-form" style="margin-bottom:12px">
    <div><label for="tahun">Tahun</label><input type="number" id="tahun" name="tahun" value="{{ $tahun }}" min="2024" max="2100"></div>
    <button class="tombol sekunder">Tampilkan</button>
    <a class="tombol sekunder" href="{{ route('spp.laporan', ['tahun' => $tahun, 'unduh' => 1]) }}">Unduh Excel</a>
</form>
<p class="abu">Pemasukan dihitung dari tanggal bayar. Pembayaran yang dibatalkan tidak dihitung.</p>
<div class="kartu tabel-gulir" style="padding:0">
<table>
    <thead><tr><th>Bulan</th><th class="kanan">Pemasukan</th><th class="kanan">Transaksi</th><th>Tagihan bulan itu</th></tr></thead>
    <tbody>
    @foreach($perBulan as $bulan => $v)
        @php($st = $statusTagihan->get($bulan, collect())->keyBy('status'))
        <tr>
            <td>{{ $F::bulan($bulan) }}</td>
            <td class="kanan">{{ $F::rupiah($v['jumlah']) }}</td>
            <td class="kanan">{{ $v['transaksi'] }}</td>
            <td class="kecil">
                @if(in_array($bulan, $libur))<span class="lencana">Libur</span>
                @elseif($st->isNotEmpty())
                    {{ (int) ($st['lunas']->n ?? 0) }} lunas, {{ (int) ($st['belum']->n ?? 0) }} belum
                @else - @endif
            </td>
        </tr>
    @endforeach
    </tbody>
    <tfoot><tr><th>Total</th><th class="kanan">{{ $F::rupiah(collect($perBulan)->sum('jumlah')) }}</th><th class="kanan">{{ collect($perBulan)->sum('transaksi') }}</th><th></th></tr></tfoot>
</table>
</div>
@endsection
