@extends('layouts.app', ['judul' => 'Keuangan'])
@php($F = \App\Support\Format::class)
@php($k = $kas)

@section('isi')
@include('partials.tab-keuangan')
<div class="kepala-halaman">
    <div><h1>Keuangan</h1><p>Kas {{ $F::bulan($bulan) }}</p></div>
    <form method="get" style="min-width:170px"><label for="bln" class="kecil">Ganti bulan</label>
        <input type="month" id="bln" name="bulan" value="{{ $bulan }}" max="{{ today()->format('Y-m') }}" onchange="this.form.submit()"></form>
</div>
@if($errors->any())<div class="pesan galat"><x-ikon n="peringatan" /> <div>{{ $errors->first() }}</div></div>@endif

@if(! $adaSaldoAwal)
    <form method="post" action="{{ route('keuangan.saldo') }}" class="kartu" style="border-color:var(--emas)">
        @csrf
        <div class="kartu-judul"><h3>Mulai pembukuan kas</h3></div>
        <p class="kecil abu">Isi sekali saja: sejak bulan apa kas dicatat di aplikasi, dan berapa uang kas yang ada di awal bulan itu.</p>
        <div class="grid grid-2" style="gap:8px;margin:0">
            <div class="medan"><label for="km">Bulan mulai</label><input type="month" id="km" name="kas_mulai" value="{{ today()->format('Y-m') }}" required></div>
            <div class="medan"><label for="ks">Saldo awal (Rp)</label><input type="number" id="ks" name="kas_saldo_awal" min="0" step="1000" required placeholder="0"></div>
        </div>
        <button class="tombol penuh">Simpan saldo awal</button>
    </form>
@elseif($k['sebelum_mulai'])
    <div class="pesan info"><x-ikon n="kalender" /> <div>Pembukuan kas dimulai {{ $F::bulan($mulai) }}. Bulan ini belum tercatat.</div></div>
@endif

<div class="kartu saldo-kas">
    <div class="kecil">Saldo akhir {{ $F::bulan($bulan) }}</div>
    <div class="saldo-angka">{{ $F::rupiah($k['saldo_akhir']) }}</div>
    <div class="saldo-rinci">
        <div><small>Saldo awal</small><b>{{ $F::rupiah($k['saldo_awal']) }}</b></div>
        <div><small>Masuk</small><b class="naik">+{{ $F::rupiah($k['masuk']) }}</b></div>
        <div><small>Keluar</small><b class="turun">−{{ $F::rupiah($k['keluar']) }}</b></div>
    </div>
</div>

<div class="grid grid-2" style="align-items:start">
    <div class="kartu tabel">
        <div class="kartu-judul" style="padding:14px 16px 0"><h3>Rincian bulan ini</h3></div>
        <table class="detail">
            <tr><th>SPP diterima</th><td class="naik">{{ $F::rupiah($k['spp']) }}</td></tr>
            <tr><th>Pemasukan lain</th><td class="naik">{{ $F::rupiah($k['masuk_lain']) }}</td></tr>
            <tr><th>Gaji ustadz dibayar</th><td class="turun">{{ $F::rupiah($k['gaji']) }}</td></tr>
            <tr><th>Pengeluaran lain</th><td class="turun">{{ $F::rupiah($k['keluar_lain']) }}</td></tr>
        </table>
        <div style="display:flex;gap:6px;flex-wrap:wrap;padding:12px 16px">
            <a class="tombol kecil sekunder" href="{{ route('keuangan.laporan', ['bulan' => $bulan]) }}" target="_blank"><x-ikon n="dokumen" u="16" /> Cetak laporan</a>
            <a class="tombol kecil sekunder" href="{{ route('keuangan.excel', ['bulan' => $bulan]) }}"><x-ikon n="unduh" u="16" /> Excel</a>
            <a class="tombol kecil" href="{{ route('keuangan.kas', ['bulan' => $bulan]) }}"><x-ikon n="plus" u="16" /> Catat kas lain</a>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-judul"><h3>Cukupkah untuk gaji?</h3></div>
        @php($cukup = $k['saldo_akhir'] >= $gajiBelum)
        <table class="detail">
            <tr><th>Gaji {{ $F::bulan($bulan) }} belum dibayar</th><td>{{ $F::rupiah($gajiBelum) }}</td></tr>
            <tr><th>Saldo kas</th><td>{{ $F::rupiah($k['saldo_akhir']) }}</td></tr>
            <tr><th>SPP masih tertunggak</th><td>{{ $F::rupiah($tunggakan) }}</td></tr>
        </table>
        @if($gajiBelum === 0)
            <div class="pesan ok" style="margin:12px 0 0"><x-ikon n="centang" /> <div>Tidak ada gaji yang menunggu dibayar.</div></div>
        @elseif($cukup)
            <div class="pesan ok" style="margin:12px 0 0"><x-ikon n="centang" /> <div>Kas cukup. Sisa setelah gaji {{ $F::rupiah($k['saldo_akhir'] - $gajiBelum) }}.</div></div>
        @else
            <div class="pesan galat" style="margin:12px 0 0"><x-ikon n="peringatan" /> <div>Kurang {{ $F::rupiah($gajiBelum - $k['saldo_akhir']) }}.
                @if($tunggakan)Menagih tunggakan SPP bisa menutupnya. <a href="{{ route('admin.pesan.create', ['jenis' => 'tunggakan']) }}">Kirim pengingat SPP</a>@endif</div></div>
        @endif
    </div>
</div>

@if($grafik->count() > 1)
@php($maks = max(1, $grafik->max(fn ($g) => max($g['masuk'], $g['keluar']))))
<div class="kartu">
    <div class="kartu-judul"><h3>Arus kas {{ $grafik->count() }} bulan</h3><span class="kecil"><i class="titik naik-bg"></i> Masuk <i class="titik turun-bg"></i> Keluar</span></div>
    <div class="grafik-kas">
        @foreach($grafik as $g)
            <a href="{{ route('keuangan.index', ['bulan' => $g['bulan']]) }}" class="kol {{ $g['bulan'] === $bulan ? 'aktif' : '' }}" title="{{ $F::bulan($g['bulan']) }}: masuk {{ $F::rupiah($g['masuk']) }}, keluar {{ $F::rupiah($g['keluar']) }}, saldo {{ $F::rupiah($g['saldo_akhir']) }}">
                <div class="batang"><span class="naik-bg" style="height:{{ round($g['masuk'] / $maks * 100) }}%"></span><span class="turun-bg" style="height:{{ round($g['keluar'] / $maks * 100) }}%"></span></div>
                <small>{{ \Illuminate\Support\Str::of($F::bulan($g['bulan']))->before(' ')->substr(0, 3) }}</small>
            </a>
        @endforeach
    </div>
</div>
@endif

@if($adaSaldoAwal)
<details class="kartu" style="padding:12px 16px"><summary class="kecil" style="cursor:pointer;font-weight:600">Ubah saldo awal pembukuan ({{ $F::bulan($mulai) }}: {{ $F::rupiah($saldoAwal) }})</summary>
    <form method="post" action="{{ route('keuangan.saldo') }}" style="margin-top:10px">@csrf
        <div class="grid grid-2" style="gap:8px;margin:0">
            <div class="medan"><label for="km2">Bulan mulai</label><input type="month" id="km2" name="kas_mulai" value="{{ $mulai }}" required></div>
            <div class="medan"><label for="ks2">Saldo awal (Rp)</label><input type="number" id="ks2" name="kas_saldo_awal" min="0" step="1000" value="{{ $saldoAwal }}" required></div>
        </div>
        <button class="tombol sekunder kecil" onclick="return confirm('Mengubah saldo awal akan mengubah saldo semua bulan. Lanjutkan?')">Simpan</button>
    </form>
</details>
@endif
@endsection
