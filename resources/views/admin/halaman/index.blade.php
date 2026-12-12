@extends('layouts.app', ['judul' => 'Halaman situs'])

@section('isi')
<h1>Halaman situs</h1>
<p class="abu">Ubah isi halaman publik. Program dan jadwal di Beranda diambil dari pengaturan aplikasi.</p>
<div class="kartu" style="padding:0">
<table>
    @foreach($daftar as $slug => $nama)
        <tr><td>{{ $nama }}</td><td class="kanan"><a href="{{ route('admin.halaman.edit', $slug) }}">Ubah</a></td></tr>
    @endforeach
</table>
</div>
@endsection
