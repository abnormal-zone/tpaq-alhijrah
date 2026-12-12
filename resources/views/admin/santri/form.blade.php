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

    <section class="kartu">
        <div class="kartu-judul"><h3>Data murid</h3><span class="lingkar" style="width:38px;height:38px;background:var(--hijau-muda);color:var(--hijau)"><x-ikon n="pengguna" u="18" /></span></div>
        <div class="medan"><label for="nama">Nama lengkap *</label><input type="text" id="nama" name="nama" value="{{ $v('nama') }}" required maxlength="100"></div>
        <div class="grid grid-2">
            <div class="medan"><label for="tempat_lahir">Tempat lahir</label><input type="text" id="tempat_lahir" name="tempat_lahir" value="{{ $v('tempat_lahir') }}" maxlength="100"></div>
            <div class="medan"><label for="tanggal_lahir">Tanggal lahir</label><input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ $tgl('tanggal_lahir') }}"></div>
        </div>
        <div class="grid grid-2">
            <div class="medan"><label for="jenis_kelamin">Jenis kelamin *</label>
                <select id="jenis_kelamin" name="jenis_kelamin" required>
                    <option value="L" @selected($v('jenis_kelamin') === 'L')>Laki-laki</option>
                    <option value="P" @selected($v('jenis_kelamin') === 'P')>Perempuan</option>
                </select>
            </div>
            <div class="medan"><label for="anak_ke">Anak ke</label>
                <div style="display:flex;align-items:center;gap:8px">
                    <input type="number" id="anak_ke" name="anak_ke" value="{{ $v('anak_ke') }}" min="1" max="30" inputmode="numeric">
                    <span class="abu">dari</span>
                    <input type="number" id="dari_bersaudara" name="dari_bersaudara" value="{{ $v('dari_bersaudara') }}" min="1" max="30" inputmode="numeric" aria-label="Jumlah bersaudara">
                </div>
            </div>
        </div>
        <div class="medan"><label for="alamat">Alamat</label><input type="text" id="alamat" name="alamat" value="{{ $v('alamat') }}" maxlength="255"></div>
        <div class="medan" style="margin-bottom:0">
            <label for="foto">Foto 2x3 murid</label>
            @if($santri->foto)
                <div style="display:flex;gap:12px;align-items:center;margin-bottom:8px"><img src="{{ route('admin.santri.foto', $santri) }}" alt="" style="width:60px;height:80px;object-fit:cover"><span class="kecil abu">Unggah foto baru untuk mengganti.</span></div>
            @endif
            <input type="file" id="foto" name="foto" accept="image/*">
            <div class="bantuan">Boleh langsung dari kamera HP. Foto diperkecil otomatis.</div>
        </div>
    </section>

    @foreach(['ayah' => 'Ayah', 'ibu' => 'Ibu'] as $o => $label)
    <section class="kartu">
        <div class="kartu-judul"><h3>Data {{ strtolower($label) }}</h3><span class="lingkar" style="width:38px;height:38px;background:var(--emas-muda);color:#8a5a10"><x-ikon n="pengguna" u="18" /></span></div>
        <div class="medan"><label for="nama_{{ $o }}">Nama {{ strtolower($label) }}</label><input type="text" id="nama_{{ $o }}" name="nama_{{ $o }}" value="{{ $v('nama_'.$o) }}" maxlength="100"></div>
        <div class="grid grid-2">
            <div class="medan"><label for="tempat_lahir_{{ $o }}">Tempat lahir</label><input type="text" id="tempat_lahir_{{ $o }}" name="tempat_lahir_{{ $o }}" value="{{ $v('tempat_lahir_'.$o) }}" maxlength="100"></div>
            <div class="medan"><label for="tanggal_lahir_{{ $o }}">Tanggal lahir</label><input type="date" id="tanggal_lahir_{{ $o }}" name="tanggal_lahir_{{ $o }}" value="{{ $tgl('tanggal_lahir_'.$o) }}"></div>
        </div>
        <div class="medan"><label for="pekerjaan_{{ $o }}">Pekerjaan</label><input type="text" id="pekerjaan_{{ $o }}" name="pekerjaan_{{ $o }}" value="{{ $v('pekerjaan_'.$o) }}" maxlength="100"></div>
        <div class="medan" style="margin-bottom:0"><label for="alamat_{{ $o }}">Alamat sekarang</label><input type="text" id="alamat_{{ $o }}" name="alamat_{{ $o }}" value="{{ $v('alamat_'.$o) }}" maxlength="255" placeholder="Kosongkan jika sama dengan alamat murid"></div>
    </section>
    @endforeach

    <section class="kartu">
        <div class="kartu-judul"><h3>Kontak dan kelengkapan</h3><span class="lingkar" style="width:38px;height:38px;background:var(--biru-muda);color:var(--biru)"><x-ikon n="telepon" u="18" /></span></div>
        <div class="grid grid-2">
            <div class="medan"><label for="wa_wali">No. Tlp/WA orang tua/wali</label><input type="text" id="wa_wali" name="wa_wali" inputmode="tel" value="{{ $v('wa_wali') }}" maxlength="20" placeholder="08..."></div>
            <div class="medan"><label for="nama_wali">Nama wali</label><input type="text" id="nama_wali" name="nama_wali" value="{{ $v('nama_wali') }}" maxlength="100">
                <div class="bantuan">Isi jika yang mengurus bukan ayah atau ibu.</div></div>
        </div>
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
