@extends('layouts.app', ['judul' => 'Perkembangan '.$kelompok->nama])
@php($F = \App\Support\Format::class)

@section('isi')
<div class="kepala-halaman">
    <div><h1>{{ $kelompok->nama }}</h1><p>Perkembangan belajar · {{ $F::tanggal($tanggal, true) }}</p></div>
    <form method="get" action="{{ route('perkembangan.form', $kelompok) }}" style="min-width:170px">
        <label for="tgl" class="kecil">Ganti tanggal</label>
        <input type="date" id="tgl" name="tanggal" value="{{ $tanggal }}" max="{{ today()->toDateString() }}" onchange="this.form.submit()">
    </form>
</div>

@if($anggota->isEmpty())
    <div class="kartu kosong"><span class="lingkar"><x-ikon n="pengguna" /></span>Belum ada santri aktif di kelompok ini.</div>
@else
<p class="kecil abu">Isi hanya santri yang ada perkembangannya. Contoh bacaan: <em>Iqro 3 hal. 12</em> atau <em>QS Al-Mulk ayat 1-10</em>. Kolom kosong tidak disimpan.</p>
<form method="post" action="{{ route('perkembangan.simpan', $kelompok) }}">
    @csrf
    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
    @foreach($anggota as $s)
        @php($h = $hariIni[$s->id] ?? null)
        @php($t = $terakhir[$s->id] ?? null)
        <div class="kartu" style="padding:14px 16px;margin-bottom:10px">
            <div style="display:flex;gap:10px;align-items:center;margin-bottom:10px">
                <span class="avatar {{ $s->jenis_kelamin === 'P' ? 'p' : '' }}">{{ $F::inisial($s->nama) }}</span>
                <div style="min-width:0"><strong>{{ $s->nama }}</strong>
                    @if($t)<div class="kecil abu">Terakhir {{ $F::tanggal($t->tanggal) }}: {{ collect([$t->bacaan, $t->hafalan])->filter()->implode(' · ') ?: $t->catatan }}</div>@endif
                </div>
                @if($h)<span class="lencana hijau" style="margin-left:auto">Tercatat</span>@endif
            </div>
            <div class="grid grid-2" style="gap:8px;margin:0">
                <input name="p[{{ $s->id }}][bacaan]" value="{{ old('p.'.$s->id.'.bacaan', $h?->bacaan) }}" maxlength="100" placeholder="Bacaan (Iqro/juz/surah)" aria-label="Bacaan {{ $s->nama }}">
                <input name="p[{{ $s->id }}][hafalan]" value="{{ old('p.'.$s->id.'.hafalan', $h?->hafalan) }}" maxlength="150" placeholder="Hafalan (surah, doa, hadits)" aria-label="Hafalan {{ $s->nama }}">
            </div>
            <input name="p[{{ $s->id }}][catatan]" value="{{ old('p.'.$s->id.'.catatan', $h?->catatan) }}" maxlength="255" placeholder="Catatan untuk orang tua (adab, kelancaran, dll.)" aria-label="Catatan {{ $s->nama }}" style="margin-top:8px">
        </div>
    @endforeach
    <div class="simpan-tetap"><button class="tombol penuh besar"><x-ikon n="centang" /> Simpan perkembangan</button></div>
</form>
@endif
@endsection
