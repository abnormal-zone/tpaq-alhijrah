@extends('layouts.app', ['judul' => 'Absensi '.$kelompok->nama])
@php($F = \App\Support\Format::class)

@section('isi')
<div class="kepala-halaman">
    <div>
        <h1>{{ $kelompok->nama }}</h1>
        <p>{{ $F::tanggal($tanggal, true) }} ·
            @if($sesi)<span class="lencana hijau"><x-ikon n="centang" u="13" /> Tersimpan {{ $sesi->diisi_pada?->format('H.i') }}</span>@else<span class="lencana kuning">Belum disimpan</span>@endif
        </p>
    </div>
    <form method="get" action="{{ route('absensi.form', $kelompok) }}" style="min-width:170px">
        <label for="tgl" class="kecil">Ganti tanggal</label>
        <input type="date" id="tgl" name="tanggal" value="{{ $tanggal }}" max="{{ today()->toDateString() }}" @if($tanggalMin) min="{{ $tanggalMin }}" @endif onchange="this.form.submit()">
        <noscript><button class="tombol sekunder kecil" style="margin-top:6px">Buka</button></noscript>
    </form>
</div>
@if($akhirPekan)<div class="pesan info"><x-ikon n="libur" /> <div>Tanggal ini hari Sabtu atau Ahad. Pastikan memang ada kegiatan.</div></div>@endif

@if($anggota->isEmpty())
    <div class="kartu kosong"><span class="lingkar"><x-ikon n="pengguna" /></span>Belum ada santri aktif di kelompok ini pada tanggal tersebut.</div>
@else
<div class="ringkas-absen" aria-live="polite">
    <div class="h"><b id="n-H">0</b><small>Hadir</small></div>
    <div class="i"><b id="n-I">0</b><small>Izin</small></div>
    <div class="s"><b id="n-S">0</b><small>Sakit</small></div>
    <div class="a"><b id="n-A">0</b><small>Alpa</small></div>
</div>
<form method="post" action="{{ route('absensi.simpan', $kelompok) }}" id="form-absen">
    @csrf
    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
    <p class="kecil abu">Semua santri sudah Hadir. Ubah hanya yang tidak hadir.</p>
    <div class="kartu tabel">
        @foreach($anggota as $s)
            @php($cur = $tersimpan[$s->id]->status ?? 'H')
            @php($cat = $tersimpan[$s->id]->catatan ?? '')
            <div class="santri-baris">
                <div class="santri-nama"><span class="avatar {{ $s->jenis_kelamin === 'P' ? 'p' : '' }}">{{ $F::inisial($s->nama) }}</span><span>{{ $s->nama }}</span></div>
                <div class="pilih-status" role="radiogroup" aria-label="Status {{ $s->nama }}">
                    @foreach(\App\Models\Absensi::STATUS as $kode => $label)
                        <input type="radio" id="st{{ $s->id }}{{ $kode }}" name="status[{{ $s->id }}]" value="{{ $kode }}" @checked($cur === $kode) data-santri="{{ $s->id }}">
                        <label for="st{{ $s->id }}{{ $kode }}" class="s-{{ $kode }}" title="{{ $label }}">{{ $kode }}</label>
                    @endforeach
                </div>
                <div class="catatan-absen {{ $cur !== 'H' || $cat ? 'tampil' : '' }}" id="cat{{ $s->id }}">
                    <input type="text" name="catatan[{{ $s->id }}]" value="{{ $cat }}" placeholder="Catatan, misalnya: demam" maxlength="255">
                </div>
            </div>
        @endforeach
    </div>
    <div class="simpan-tetap">
        <button class="tombol penuh besar" type="submit"><x-ikon n="centang" /> Simpan absensi</button>
    </div>
</form>
<script>
(function () {
    var f = document.getElementById('form-absen');
    function hitung() {
        var n = {H: 0, I: 0, S: 0, A: 0};
        f.querySelectorAll('.pilih-status input:checked').forEach(function (r) { n[r.value]++; });
        for (var k in n) document.getElementById('n-' + k).textContent = n[k];
    }
    f.addEventListener('change', function (e) {
        var r = e.target;
        if (r.dataset && r.dataset.santri && r.value !== 'H') document.getElementById('cat' + r.dataset.santri).classList.add('tampil');
        hitung();
    });
    hitung();
})();
</script>
@endif

<p style="margin-top:16px"><a class="tombol sekunder kecil" href="{{ route('absensi.rekap.kelompok', $kelompok) }}"><x-ikon n="grafik" u="16" /> Rekap bulanan</a></p>
@endsection
