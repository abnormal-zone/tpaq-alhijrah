@extends('layouts.app', ['judul' => 'Rekap '.$kelompok->nama])
@php($F = \App\Support\Format::class)

@section('isi')
<h1>Rekap {{ $kelompok->nama }}</h1>
<form method="get" class="baris-form" style="margin-bottom:12px">
    <div><label for="bulan">Bulan</label><input type="month" id="bulan" name="bulan" value="{{ $bulan }}"></div>
    <button class="tombol sekunder">Tampilkan</button>
    <a class="tombol sekunder" href="{{ route('absensi.rekap.kelompok', [$kelompok, 'bulan' => $bulan, 'unduh' => 1]) }}">Unduh Excel</a>
</form>
<p class="abu">{{ $F::bulan($bulan) }} · {{ $sesi->count() }} sesi tercatat</p>

@if($sesi->isEmpty())
    <p class="pesan info">Belum ada absensi pada bulan ini.</p>
@else
<div class="tabel-gulir kartu" style="padding:0">
<table class="rapat">
    <thead><tr>
        <th>Nama</th>
        @foreach($sesi as $s)<th>{{ $s->tanggal->format('d') }}</th>@endforeach
        <th>H</th><th>I</th><th>S</th><th>A</th>
    </tr></thead>
    <tbody>
    @foreach($santri as $st)
        @php($hit = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0])
        <tr>
            <td><a href="{{ route('absensi.rekap.santri', [$st, 'bulan' => $bulan]) }}">{{ $st->nama }}</a></td>
            @foreach($sesi as $s)
                @php($v = $grid[$st->id][$s->tanggal->toDateString()] ?? '')
                @php($v && $hit[$v]++)
                <td @class(['merah' => $v === 'A'])>{{ $v === 'H' ? '·' : $v }}</td>
            @endforeach
            <td>{{ $hit['H'] }}</td><td>{{ $hit['I'] }}</td><td>{{ $hit['S'] }}</td><td>{{ $hit['A'] }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
<p class="kecil abu">Titik berarti hadir. Kosong berarti santri belum menjadi anggota pada tanggal itu.</p>
@endif
@endsection
