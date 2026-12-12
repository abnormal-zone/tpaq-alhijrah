@extends('layouts.app', ['judul' => 'SPP '.$santri->nama])
@php($F = \App\Support\Format::class)

@section('isi')
<p><a href="{{ route('spp.index') }}">Kembali ke daftar</a></p>
<h1>{{ $santri->nama }}</h1>
<p class="abu">{{ \App\Models\Santri::STATUS[$santri->status] }} · Wali: {{ $santri->nama_wali ?: '-' }} {{ $santri->wa_wali ? '('.$santri->wa_wali.')' : '' }}</p>

<h2>Catat pembayaran</h2>
@if($belum->isEmpty())
    <p class="pesan ok">Tidak ada tagihan yang belum lunas.</p>
@else
<form method="post" action="{{ route('spp.bayar', $santri) }}" enctype="multipart/form-data" class="kartu" id="form-bayar">
    @csrf
    <label>Pilih bulan yang dibayar</label>
    <div class="bulan-pilih" style="margin-bottom:14px">
        @foreach($belum as $t)
            <label><input type="checkbox" name="tagihan[]" value="{{ $t->id }}" data-nominal="{{ $t->nominal }}" @checked(in_array($t->id, old('tagihan', [])))> {{ $t->nama_bulan }}</label>
        @endforeach
    </div>
    <p><strong>Total: <span id="total">Rp0</span></strong></p>
    <div class="grid grid-2">
        <div class="medan"><label for="tanggal">Tanggal bayar</label><input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
        <div class="medan"><label for="cara_bayar">Cara bayar</label>
            <select id="cara_bayar" name="cara_bayar">
                <option value="tunai" @selected(old('cara_bayar') === 'tunai')>Tunai</option>
                <option value="transfer" @selected(old('cara_bayar') === 'transfer')>Transfer</option>
            </select>
        </div>
    </div>
    <div class="medan">
        <label for="bukti">Foto bukti (opsional)</label>
        <input type="file" id="bukti" name="bukti" accept="image/*">
        <div class="bantuan">Foto otomatis dikecilkan supaya hemat ruang.</div>
    </div>
    <button class="tombol penuh" type="submit">Simpan pembayaran</button>
</form>
<script>
(function () {
    var f = document.getElementById('form-bayar');
    function hitung() {
        var t = 0;
        f.querySelectorAll('input[name="tagihan[]"]:checked').forEach(function (c) { t += parseInt(c.dataset.nominal, 10); });
        document.getElementById('total').textContent = 'Rp' + t.toLocaleString('id-ID');
    }
    f.addEventListener('change', hitung); hitung();
})();
</script>
@endif

<h2>Riwayat tagihan</h2>
<div class="kartu" style="padding:0">
<table>
    <thead><tr><th>Bulan</th><th>Nominal</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse($santri->tagihan->sortByDesc('bulan') as $t)
        <tr>
            <td>{{ $t->nama_bulan }}</td>
            <td>{{ $F::rupiah($t->nominal) }}</td>
            <td>
                @if($t->status === 'lunas')<span class="lencana hijau">Lunas</span>
                @elseif($t->status === 'belum')<span class="lencana merah">Belum lunas</span>
                @else<span class="lencana" title="{{ $t->alasan_batal }}">Batal</span> <span class="kecil abu">{{ $t->alasan_batal }}</span>@endif
            </td>
            <td class="kanan">
                @if($t->status === 'belum')
                <details><summary class="kecil">Batalkan</summary>
                    <form method="post" action="{{ route('spp.tagihan.batal', $t) }}" style="margin-top:6px">@csrf
                        <input type="text" name="alasan" placeholder="Alasan" required minlength="5">
                        <button class="tombol bahaya kecil" style="margin-top:4px">Batalkan tagihan</button>
                    </form>
                </details>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="4" class="abu">Belum ada tagihan.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<details class="kartu">
    <summary>Tambah tagihan manual</summary>
    <p class="kecil abu" style="margin-top:8px">Untuk santri baru yang masuk di tengah bulan dan tetap membayar bulan itu.</p>
    <form method="post" action="{{ route('spp.tagihan.tambah', $santri) }}" class="baris-form">@csrf
        <div><label for="bulan">Bulan</label><input type="month" id="bulan" name="bulan" value="{{ now()->format('Y-m') }}" required></div>
        <button class="tombol sekunder">Tambah</button>
    </form>
</details>

<h2>Riwayat pembayaran</h2>
@forelse($santri->pembayaran as $p)
    <div class="kartu">
        <a href="{{ route('spp.pembayaran', $p) }}"><strong>{{ $F::rupiah($p->jumlah) }}</strong></a>
        · {{ $F::tanggal($p->tanggal) }} · {{ ucfirst($p->cara_bayar) }}
        @if($p->dibatalkan)<span class="lencana merah">Dibatalkan</span>@endif
        <div class="kecil abu">{{ $p->tagihan->map->nama_bulan->implode(', ') }} · dicatat {{ $p->pencatat?->nama }}</div>
    </div>
@empty
    <p class="abu">Belum ada pembayaran.</p>
@endforelse
@endsection
