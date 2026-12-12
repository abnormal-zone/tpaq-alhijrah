@extends('layouts.app', ['judul' => $santri->exists ? 'Ubah santri' : 'Tambah santri'])
@php
    $v = fn ($k) => old($k, $santri->{$k});
    $tgl = fn ($k) => old($k, $santri->{$k}?->toDateString());
@endphp

@section('isi')
<a class="kembali" href="{{ $santri->exists ? route('admin.santri.show', $santri) : route('admin.santri.index') }}"><x-ikon n="panah" u="16" /> {{ $santri->exists ? $santri->nama : 'Semua santri' }}</a>
<div class="kepala-halaman"><div><h1>{{ $santri->exists ? 'Ubah data santri' : 'Tambah santri' }}</h1><p>Sesuai Formulir Pendaftaran Santri. Hanya Nama, jenis kelamin, dan tanggal masuk yang wajib.</p></div></div>

<form method="post" action="{{ $santri->exists ? route('admin.santri.update', $santri) : route('admin.santri.store') }}" enctype="multipart/form-data">
    @csrf
    @if($santri->exists) @method('PUT') @endif

    @include('partials.data-diri', ['m' => $santri, 'fotoUrl' => $santri->foto ? route('admin.santri.foto', $santri) : null])

    <section class="kartu">
        <div class="kartu-judul"><h3>Kelengkapan berkas</h3><span class="lingkar" style="width:38px;height:38px;background:var(--hijau-muda);color:var(--hijau)"><x-ikon n="dokumen" u="18" /></span></div>
        <label>Fotokopi yang sudah diserahkan</label>
        <label class="centang"><input type="checkbox" name="berkas_akta" value="1" @checked(old('berkas_akta', $santri->berkas_akta))> Akte kelahiran</label>
        <label class="centang" style="margin-bottom:0"><input type="checkbox" name="berkas_kk" value="1" @checked(old('berkas_kk', $santri->berkas_kk))> Kartu keluarga</label>
    </section>

    <section class="kartu">
        <div class="kartu-judul"><h3>Status di TPAQ</h3><span class="lingkar" style="width:38px;height:38px;background:var(--hijau-muda);color:var(--hijau)"><x-ikon n="kelompok" u="18" /></span></div>
        <div class="grid grid-2">
            <div class="medan"><label for="tanggal_masuk">Tanggal masuk *</label><input type="date" id="tanggal_masuk" name="tanggal_masuk" value="{{ $tgl('tanggal_masuk') }}" required>
                <div class="bantuan">SPP mulai ditagih bulan berikutnya, kecuali masuk tanggal 1.</div></div>
            <div class="medan"><label for="status">Status</label>
                <select id="status" name="status">
                    @foreach(\App\Models\Santri::STATUS as $k => $l)<option value="{{ $k }}" @selected($v('status') === $k)>{{ $l }}</option>@endforeach
                </select>
                <div class="bantuan">Santri Cuti tidak ditagih SPP dan tidak muncul di absensi.</div>
            </div>
        </div>
        @unless($santri->exists)
            <div class="medan" style="margin-bottom:0"><label for="kelompok_id">Kelompok</label>
                <select id="kelompok_id" name="kelompok_id">
                    <option value="">Belum ditentukan</option>
                    @foreach($daftarKelompok as $k)<option value="{{ $k->id }}" @selected((string) old('kelompok_id') === (string) $k->id)>{{ $k->nama }}</option>@endforeach
                </select>
            </div>
        @endunless
    </section>

    <div class="simpan-tetap"><button class="tombol penuh besar"><x-ikon n="centang" /> Simpan data santri</button></div>
</form>
@endsection
