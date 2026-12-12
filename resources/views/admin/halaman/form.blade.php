@extends('layouts.app', ['judul' => 'Ubah '.$h->judul])

@section('isi')
<h1>Ubah halaman: {{ \App\Models\Halaman::DAFTAR[$h->slug] }}</h1>
<form method="post" action="{{ route('admin.halaman.update', $h->slug) }}" class="kartu">
    @csrf @method('PUT')
    <div class="medan"><label for="judul">Judul</label><input type="text" id="judul" name="judul" value="{{ old('judul', $h->judul) }}" required maxlength="150"></div>
    <div class="medan"><label for="isi">Isi</label><textarea id="isi" name="isi" style="min-height:320px">{{ old('isi', $h->isi) }}</textarea>
        <div class="bantuan">Format sederhana: "## Judul bagian", **tebal**, "- " untuk daftar, baris kosong untuk paragraf baru.</div></div>
    <button class="tombol">Simpan</button>
    <a href="{{ route('admin.halaman.index') }}" style="margin-left:10px">Batal</a>
</form>
@endsection
