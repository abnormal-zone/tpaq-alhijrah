@extends('layouts.app', ['judul' => $santri->exists ? 'Ubah santri' : 'Tambah santri'])

@section('isi')
<h1>{{ $santri->exists ? 'Ubah data '.$santri->nama : 'Tambah santri' }}</h1>
<form method="post" action="{{ $santri->exists ? route('admin.santri.update', $santri) : route('admin.santri.store') }}" class="kartu">
    @csrf
    @if($santri->exists) @method('PUT') @endif
    <div class="medan"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="{{ old('nama', $santri->nama) }}" required maxlength="100"></div>
    <div class="grid grid-2">
        <div class="medan"><label for="jenis_kelamin">Jenis kelamin</label>
            <select id="jenis_kelamin" name="jenis_kelamin" required>
                <option value="L" @selected(old('jenis_kelamin', $santri->jenis_kelamin) === 'L')>Laki-laki</option>
                <option value="P" @selected(old('jenis_kelamin', $santri->jenis_kelamin) === 'P')>Perempuan</option>
            </select>
        </div>
        <div class="medan"><label for="tanggal_lahir">Tanggal lahir</label><input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir', $santri->tanggal_lahir?->toDateString()) }}"></div>
    </div>
    <div class="medan"><label for="alamat">Alamat</label><input type="text" id="alamat" name="alamat" value="{{ old('alamat', $santri->alamat) }}" maxlength="255"></div>
    <div class="grid grid-2">
        <div class="medan"><label for="nama_wali">Nama wali</label><input type="text" id="nama_wali" name="nama_wali" value="{{ old('nama_wali', $santri->nama_wali) }}" maxlength="100"></div>
        <div class="medan"><label for="wa_wali">No. WA wali</label><input type="text" id="wa_wali" name="wa_wali" inputmode="tel" value="{{ old('wa_wali', $santri->wa_wali) }}" maxlength="20" placeholder="08..."></div>
    </div>
    <div class="grid grid-2">
        <div class="medan"><label for="tanggal_masuk">Tanggal masuk</label><input type="date" id="tanggal_masuk" name="tanggal_masuk" value="{{ old('tanggal_masuk', $santri->tanggal_masuk?->toDateString()) }}" required>
            <div class="bantuan">SPP mulai ditagih bulan berikutnya, kecuali masuk tanggal 1.</div></div>
        <div class="medan"><label for="status">Status</label>
            <select id="status" name="status">
                @foreach(\App\Models\Santri::STATUS as $k => $l)<option value="{{ $k }}" @selected(old('status', $santri->status) === $k)>{{ $l }}</option>@endforeach
            </select>
            <div class="bantuan">Santri Cuti tidak ditagih SPP dan tidak muncul di absensi.</div>
        </div>
    </div>
    @unless($santri->exists)
        <div class="medan"><label for="kelompok_id">Kelompok</label>
            <select id="kelompok_id" name="kelompok_id">
                <option value="">Belum ditentukan</option>
                @foreach($daftarKelompok as $k)<option value="{{ $k->id }}" @selected((string) old('kelompok_id') === (string) $k->id)>{{ $k->nama }}</option>@endforeach
            </select>
        </div>
    @endunless
    <button class="tombol">Simpan</button>
    <a href="{{ $santri->exists ? route('admin.santri.show', $santri) : route('admin.santri.index') }}" style="margin-left:10px">Batal</a>
</form>
@endsection
