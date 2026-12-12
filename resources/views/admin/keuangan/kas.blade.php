@extends('layouts.app', ['judul' => 'Kas lain-lain'])
@php($F = \App\Support\Format::class)

@section('isi')
@include('partials.tab-keuangan')
<div class="kepala-halaman">
    <div><h1>Kas lain-lain</h1><p>Pemasukan dan pengeluaran selain SPP dan gaji · {{ $F::bulan($bulan) }}</p></div>
    <form method="get" style="min-width:170px"><label for="bln" class="kecil">Ganti bulan</label>
        <input type="month" id="bln" name="bulan" value="{{ $bulan }}" max="{{ today()->format('Y-m') }}" onchange="this.form.submit()"></form>
</div>
@if($errors->any())<div class="pesan galat"><x-ikon n="peringatan" /> <div>{{ $errors->first() }}</div></div>@endif

<div class="grid grid-2" style="align-items:start">
    <form method="post" action="{{ route('keuangan.kas.simpan') }}" enctype="multipart/form-data" class="kartu">
        @csrf
        <div class="kartu-judul"><h3>Catat transaksi</h3></div>
        <div class="pilih-jenis" style="grid-template-columns:1fr 1fr;margin-bottom:14px">
            <label><input type="radio" name="jenis" value="keluar" @checked(old('jenis', 'keluar') === 'keluar')> Pengeluaran</label>
            <label><input type="radio" name="jenis" value="masuk" @checked(old('jenis') === 'masuk')> Pemasukan</label>
        </div>
        <div class="grid grid-2" style="gap:8px;margin:0">
            <div class="medan"><label for="tgl">Tanggal</label><input type="date" id="tgl" name="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
            <div class="medan"><label for="nom">Nominal (Rp)</label><input type="number" id="nom" name="nominal" min="1" step="500" value="{{ old('nominal') }}" required></div>
        </div>
        <div class="medan"><label for="kat">Kategori</label>
            <select id="kat" name="kategori" required>
                @foreach(\App\Models\TransaksiKas::KATEGORI as $j => $ks)
                    <optgroup label="{{ $j === 'masuk' ? 'Pemasukan' : 'Pengeluaran' }}" data-j="{{ $j }}">
                        @foreach($ks as $kk)<option value="{{ $kk }}" @selected(old('kategori') === $kk)>{{ $kk }}</option>@endforeach
                    </optgroup>
                @endforeach
            </select></div>
        <div class="medan"><label for="ur">Keterangan</label><input id="ur" name="uraian" maxlength="255" value="{{ old('uraian') }}" required placeholder="Contoh: Beli spidol dan buku Iqro"></div>
        <div class="medan"><label for="bk">Foto nota (opsional)</label><input type="file" id="bk" name="bukti" accept="image/*"></div>
        <button class="tombol penuh"><x-ikon n="centang" /> Simpan</button>
    </form>

    <div class="kartu tabel">
        <div class="kartu-judul" style="padding:14px 16px 0"><h3>Transaksi {{ $F::bulan($bulan) }}</h3>
            <span class="kecil"><span class="naik">+{{ $F::rupiah($daftar->where('jenis', 'masuk')->sum('nominal')) }}</span> · <span class="turun">−{{ $F::rupiah($daftar->where('jenis', 'keluar')->sum('nominal')) }}</span></span></div>
        @forelse($daftar as $t)
            <details class="baris-rekap">
                <summary class="baris-daftar">
                    <span class="lingkar" style="width:36px;height:36px;flex:none;background:{{ $t->jenis === 'masuk' ? 'var(--hijau-muda)' : 'var(--merah-muda)' }};color:{{ $t->jenis === 'masuk' ? 'var(--hijau)' : 'var(--merah)' }}"><x-ikon :n="$t->jenis === 'masuk' ? 'plus' : 'dompet'" u="16" /></span>
                    <div class="isi"><strong>{{ $t->uraian }}</strong><span>{{ $F::tanggal($t->tanggal) }} · {{ $t->kategori }}@if($t->bukti) · nota @endif</span></div>
                    <b class="{{ $t->jenis === 'masuk' ? 'naik' : 'turun' }}" style="white-space:nowrap">{{ $t->jenis === 'masuk' ? '+' : '−' }}{{ $F::rupiah($t->nominal) }}</b>
                </summary>
                <div style="padding:0 16px 12px">
                    <div class="kecil abu">Dicatat {{ $t->pencatat?->nama ?? '-' }}, {{ $t->created_at->format('d/m/Y H.i') }}</div>
                    @if($t->bukti)<a href="{{ route('keuangan.kas.bukti', $t) }}" target="_blank"><img src="{{ route('keuangan.kas.bukti', $t) }}" alt="Nota" style="max-width:180px;border-radius:8px;margin-top:8px"></a>@endif
                    <form method="post" action="{{ route('keuangan.kas.hapus', $t) }}" style="display:flex;gap:6px;margin-top:8px" onsubmit="return confirm('Hapus transaksi ini?')">
                        @csrf @method('delete')
                        <input name="alasan" required minlength="3" maxlength="255" placeholder="Alasan hapus" aria-label="Alasan hapus">
                        <button class="tombol kecil bahaya">Hapus</button>
                    </form>
                </div>
            </details>
        @empty
            <div class="kosong" style="padding:18px">Belum ada transaksi bulan ini.</div>
        @endforelse
    </div>
</div>
<script>
(function () {
    const kat = document.getElementById('kat');
    const atur = () => {
        const j = document.querySelector('input[name=jenis]:checked').value;
        kat.querySelectorAll('optgroup').forEach(g => { g.hidden = g.dataset.j !== j; g.disabled = g.dataset.j !== j; });
        if (kat.selectedOptions[0]?.parentElement.dataset.j !== j) kat.value = kat.querySelector('optgroup[data-j=' + j + '] option').value;
    };
    document.querySelectorAll('input[name=jenis]').forEach(r => r.addEventListener('change', atur)); atur();
})();
</script>
@endsection
