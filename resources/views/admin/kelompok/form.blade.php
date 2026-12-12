@extends('layouts.app', ['judul' => $kelompok->exists ? 'Ubah kelompok' : 'Tambah kelompok'])

@section('isi')
<h1>{{ $kelompok->exists ? 'Ubah '.$kelompok->nama : 'Tambah kelompok' }}</h1>
<form method="post" action="{{ $kelompok->exists ? route('admin.kelompok.update', $kelompok) : route('admin.kelompok.store') }}" class="kartu" style="max-width:520px">
    @csrf
    @if($kelompok->exists) @method('PUT') @endif
    <div class="medan"><label for="nama">Nama kelompok</label><input type="text" id="nama" name="nama" value="{{ old('nama', $kelompok->nama) }}" required maxlength="100" placeholder="Contoh: Kelompok A (SD 1-2)"></div>
    <div class="medan"><label for="program">Program</label>
        <select id="program" name="program" required>
            @foreach(config('tpaq.program') as $p)<option value="{{ $p }}" @selected(old('program', $kelompok->program) === $p)>{{ $p }}</option>@endforeach
        </select>
    </div>
    <div class="medan"><label for="ustadz_id">Ustadz pengampu</label>
        <select id="ustadz_id" name="ustadz_id">
            <option value="">Belum ditentukan</option>
            @foreach($ustadz as $u)<option value="{{ $u->id }}" @selected((string) old('ustadz_id', $kelompok->ustadz_id) === (string) $u->id)>{{ $u->nama }}</option>@endforeach
        </select>
        <div class="bantuan">Hanya akun dengan peran Ustadz yang muncul. Buat akunnya di menu Akun.</div>
    </div>
    <div class="medan"><label for="status">Status</label>
        <select id="status" name="status">
            <option value="aktif" @selected(old('status', $kelompok->status) === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(old('status', $kelompok->status) === 'nonaktif')>Nonaktif</option>
        </select>
    </div>
    <button class="tombol">Simpan</button>
    <a href="{{ route('admin.kelompok.index') }}" style="margin-left:10px">Batal</a>
</form>
@endsection
