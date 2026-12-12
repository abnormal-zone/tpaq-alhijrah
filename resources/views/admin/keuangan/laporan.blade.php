@php($F = \App\Support\Format::class)
@php($k = $kas)
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Laporan kas {{ $F::bulan($bulan) }}</title>
<style>
    body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1d2b27; margin: 0; background: #f2f5f4; }
    .lap { max-width: 760px; margin: 20px auto; background: #fff; padding: 28px; border-radius: 14px; box-shadow: 0 4px 18px rgba(0,0,0,.08); }
    .kop { display: flex; gap: 12px; align-items: center; border-bottom: 3px solid #1a8568; padding-bottom: 12px; margin-bottom: 16px; }
    .kop img { width: 56px; height: 56px; } .kop b { display: block; font-size: 1.05rem; color: #063b36; } .kop span { font-size: .82rem; color: #5b6b66; }
    h1 { font-size: 1.1rem; margin: 0 0 14px; text-align: center; }
    table { width: 100%; border-collapse: collapse; font-size: .9rem; margin-bottom: 18px; }
    th, td { padding: 6px 6px; border-bottom: 1px solid #e6ecea; text-align: left; } th { background: #f2f9f6; font-size: .8rem; }
    td.n, th.n { text-align: right; white-space: nowrap; } tr.tebal td { font-weight: 800; border-top: 2px solid #1a8568; }
    .ttd { display: flex; justify-content: space-between; margin-top: 30px; font-size: .9rem; text-align: center; } .ttd div { width: 40%; } .ttd i { display: block; height: 60px; }
    .cetak { display: block; margin: 0 auto 20px; padding: 10px 22px; border: 0; border-radius: 10px; background: #1a8568; color: #fff; font: 700 1rem system-ui; cursor: pointer; }
    @media print { body { background: #fff; } .lap { box-shadow: none; margin: 0; padding: 0; } .cetak { display: none; } }
</style>
</head>
<body>
<div class="lap">
    <div class="kop"><img src="/logo-128.png" alt=""><div><b>{{ config('tpaq.nama') }}</b><span>{{ config('tpaq.lokasi') }}</span></div></div>
    <h1>LAPORAN KAS BULAN {{ strtoupper($F::bulan($bulan)) }}</h1>
    <table>
        <tr><td>Saldo awal</td><td class="n">{{ $F::rupiah($k['saldo_awal']) }}</td></tr>
        <tr><td>SPP diterima</td><td class="n">{{ $F::rupiah($k['spp']) }}</td></tr>
        <tr><td>Pemasukan lain</td><td class="n">{{ $F::rupiah($k['masuk_lain']) }}</td></tr>
        <tr><td>Gaji ustadz dibayar</td><td class="n">({{ $F::rupiah($k['gaji']) }})</td></tr>
        <tr><td>Pengeluaran lain</td><td class="n">({{ $F::rupiah($k['keluar_lain']) }})</td></tr>
        <tr class="tebal"><td>Saldo akhir</td><td class="n">{{ $F::rupiah($k['saldo_akhir']) }}</td></tr>
    </table>
    <table>
        <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="n">Masuk</th><th class="n">Keluar</th></tr></thead>
        <tbody>
        @forelse($rincian as $r)
            <tr><td>{{ \Carbon\Carbon::parse($r['tanggal'])->format('d/m') }}</td><td>{{ $r['kategori'] }}</td><td>{{ $r['uraian'] }}</td>
                <td class="n">{{ $r['masuk'] ? $F::rupiah($r['masuk']) : '' }}</td><td class="n">{{ $r['keluar'] ? $F::rupiah($r['keluar']) : '' }}</td></tr>
        @empty
            <tr><td colspan="5" style="text-align:center;color:#5b6b66">Tidak ada transaksi.</td></tr>
        @endforelse
        </tbody>
        <tr class="tebal"><td colspan="3">Jumlah</td><td class="n">{{ $F::rupiah($k['masuk']) }}</td><td class="n">{{ $F::rupiah($k['keluar']) }}</td></tr>
    </table>
    <div class="ttd"><div>Bendahara<i></i>(..............................)</div><div>Mengetahui, Kepala TPAQ<i></i>(..............................)</div></div>
</div>
<button class="cetak" onclick="print()">Cetak / simpan PDF</button>
</body>
</html>
