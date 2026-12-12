@extends('layouts.app', ['judul' => 'Absensi '.$kelompok->nama])
@php($F = \App\Support\Format::class)

@section('isi')
<h1>{{ $kelompok->nama }}</h1>

<form method="get" action="{{ route('absensi.form', $kelompok) }}" class="baris-form" style="margin-bottom:12px">
    <div>
        <label for="tgl">Tanggal</label>
        <input type="date" id="tgl" name="tanggal" value="{{ $tanggal }}" max="{{ today()->toDateString() }}" @if($tanggalMin) min="{{ $tanggalMin }}" @endif onchange="this.form.submit()">
    </div>
    <noscript><button class="tombol sekunder">Buka</button></noscript>
</form>
<p class="abu">{{ $F::tanggal($tanggal, true) }}
    @if($sesi) · <span class="lencana hijau">Tersimpan {{ $sesi->diisi_pada?->format('H.i') }}</span>@else · <span class="lencana kuning">Belum disimpan</span>@endif
</p>
@if($akhirPekan)<p class="pesan info">Tanggal ini hari Sabtu atau Minggu. Pastikan memang ada kegiatan.</p>@endif

@if($anggota->isEmpty())
    <p class="pesan info">Belum ada santri aktif di kelompok ini pada tanggal tersebut.</p>
@else
<form method="post" action="{{ route('absensi.simpan', $kelompok) }}">
    @csrf
    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
    <p class="kecil abu">Semua santri sudah tercentang Hadir. Ubah hanya yang tidak hadir. H Hadir, I Izin, S Sakit, A Alpa.</p>
    <div class="kartu" style="padding-top:4px;padding-bottom:4px">
        @foreach($anggota as $s)
            @php($cur = $tersimpan[$s->id]->status ?? 'H')
            @php($cat = $tersimpan[$s->id]->catatan ?? '')
            <div class="santri-baris">
                <div class="santri-nama">{{ $s->nama }}</div>
                <div class="pilih-status" role="radiogroup" aria-label="Status {{ $s->nama }}">
                    @foreach(\App\Models\Absensi::STATUS as $kode => $label)
                        <input type="radio" id="st{{ $s->id }}{{ $kode }}" name="status[{{ $s->id }}]" value="{{ $kode }}" @checked($cur === $kode) data-santri="{{ $s->id }}">
                        <label for="st{{ $s->id }}{{ $kode }}" class="s-{{ $kode }}" title="{{ $label }}">{{ $kode }}</label>
                    @endforeach
                </div>
                <div class="catatan-absen {{ $cur !== 'H' || $cat ? 'tampil' : '' }}" id="cat{{ $s->id }}">
                    <input type="text" name="catatan[{{ $s->id }}]" value="{{ $cat }}" placeholder="Catatan (opsional)" maxlength="255">
                </div>
            </div>
        @endforeach
    </div>
    <div class="simpan-tetap">
        <button class="tombol penuh" type="submit">Simpan absensi ({{ $anggota->count() }} santri)</button>
    </div>
</form>
<script>
document.querySelectorAll('.pilih-status input').forEach(function (r) {
    r.addEventListener('change', function () {
        var c = document.getElementById('cat' + r.dataset.santri);
        if (r.value !== 'H') c.classList.add('tampil');
    });
});
</script>
@endif

<p style="margin-top:16px"><a href="{{ route('absensi.rekap.kelompok', $kelompok) }}">Rekap bulanan kelompok ini</a></p>
@endsection
