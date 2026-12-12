@php($F = \App\Support\Format::class)
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Slip gaji {{ $g->user->nama }} {{ $F::bulan($bulan) }}</title>
<style>
    body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1d2b27; margin: 0; background: #f2f5f4; }
    .slip { max-width: 560px; margin: 20px auto; background: #fff; padding: 28px; border-radius: 14px; box-shadow: 0 4px 18px rgba(0,0,0,.08); }
    .kop { display: flex; gap: 12px; align-items: center; border-bottom: 3px solid #1a8568; padding-bottom: 12px; margin-bottom: 16px; }
    .kop img { width: 56px; height: 56px; }
    .kop b { display: block; font-size: 1.05rem; color: #063b36; } .kop span { font-size: .82rem; color: #5b6b66; }
    h1 { font-size: 1.1rem; margin: 0 0 12px; text-align: center; letter-spacing: .04em; }
    table { width: 100%; border-collapse: collapse; font-size: .95rem; }
    td { padding: 7px 4px; border-bottom: 1px solid #e6ecea; } td:last-child { text-align: right; white-space: nowrap; }
    tr.total td { font-weight: 800; font-size: 1.05rem; border-top: 2px solid #1a8568; border-bottom: 0; color: #063b36; }
    .info td:first-child { color: #5b6b66; width: 40%; } .info td:last-child { text-align: left; font-weight: 600; }
    .tgl { font-size: .8rem; color: #5b6b66; margin-top: 12px; line-height: 1.5; }
    .ttd { display: flex; justify-content: space-between; margin-top: 34px; font-size: .9rem; text-align: center; } .ttd div { width: 45%; } .ttd i { display: block; height: 60px; }
    .cetak { display: block; margin: 0 auto 20px; padding: 10px 22px; border: 0; border-radius: 10px; background: #1a8568; color: #fff; font: 700 1rem system-ui; cursor: pointer; }
    @media print { body { background: #fff; } .slip { box-shadow: none; margin: 0; } .cetak { display: none; } }
</style>
</head>
<body>
<div class="slip">
    <div class="kop"><img src="/logo-128.png" alt=""><div><b>{{ config('tpaq.nama') }}</b><span>{{ config('tpaq.lokasi') }}</span></div></div>
    <h1>SLIP HONOR PENGAJAR</h1>
    <table class="info">
        <tr><td>Nama</td><td>{{ $g->user->nama }}</td></tr>
        <tr><td>Bulan</td><td>{{ $F::bulan($bulan) }}</td></tr>
        <tr><td>Status</td><td>{{ $g->dibayar_pada ? 'Dibayar '.$F::tanggal($g->dibayar_pada) : ($g->dikunci_pada ? 'Belum dibayar' : 'Sementara (belum dikunci)') }}</td></tr>
    </table>
    <br>
    <table>
        <tr><td>Honor kehadiran ({{ $g->jumlah_hadir }} × {{ $F::rupiah($g->honor_per_hadir) }})</td><td>{{ $F::rupiah($g->honor) }}</td></tr>
        @if($g->tambahan)<tr><td>Tambahan</td><td>{{ $F::rupiah($g->tambahan) }}</td></tr>@endif
        @if($g->potongan)<tr><td>Potongan</td><td>- {{ $F::rupiah($g->potongan) }}</td></tr>@endif
        @if($g->catatan)<tr><td colspan="2" style="text-align:left;color:#5b6b66;font-size:.85rem">Catatan: {{ $g->catatan }}</td></tr>@endif
        <tr class="total"><td>Total diterima</td><td>{{ $F::rupiah($g->total) }}</td></tr>
    </table>
    @php($tglHadir = $kehadiran->where('status', 'hadir'))
    @if($tglHadir->isNotEmpty())
        <div class="tgl"><b>Tanggal hadir:</b> {{ $tglHadir->map(fn ($k) => $k->tanggal->format('j'))->implode(', ') }} {{ $F::bulan($bulan) }}.
            @php($lain = $kehadiran->where('status', '!=', 'hadir'))
            @if($lain->isNotEmpty())<br><b>Tidak hadir:</b> {{ $lain->map(fn ($k) => $k->tanggal->format('j').' ('.strtolower(\App\Models\KehadiranUstadz::STATUS[$k->status]).')')->implode(', ') }}.@endif
        </div>
    @endif
    <div class="ttd"><div>Penerima<i></i>{{ $g->user->nama }}</div><div>Bendahara<i></i>(..............................)</div></div>
</div>
<button class="cetak" onclick="print()">Cetak / simpan PDF</button>
</body>
</html>
