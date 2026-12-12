@extends('layouts.app', ['judul' => $u->exists ? 'Ubah akun' : 'Tambah akun'])

@section('isi')
<h1>{{ $u->exists ? 'Ubah akun '.$u->nama : 'Tambah akun' }}</h1>
<form method="post" action="{{ $u->exists ? route('admin.user.update', $u) : route('admin.user.store') }}" class="kartu" style="max-width:520px">
    @csrf
    @if($u->exists) @method('PUT') @endif
    <div class="medan"><label for="nama">Nama</label><input type="text" id="nama" name="nama" value="{{ old('nama', $u->nama) }}" required maxlength="100"></div>
    <div class="medan"><label for="username">Username</label><input type="text" id="username" name="username" value="{{ old('username', $u->username) }}" required maxlength="50" autocapitalize="none">
        <div class="bantuan">Huruf, angka, tanda minus, atau garis bawah. Tanpa spasi.</div></div>
    <div class="medan"><label for="password">{{ $u->exists ? 'Password baru' : 'Password' }}</label><input type="password" id="password" name="password" autocomplete="new-password" {{ $u->exists ? '' : 'required' }}>
        <div class="bantuan">Minimal 8 karakter.{{ $u->exists ? ' Kosongkan jika tidak diganti.' : '' }}</div></div>
    <label>Peran</label>
    <label class="centang"><input type="checkbox" name="is_ustadz" value="1" @checked(old('is_ustadz', $u->is_ustadz))> Ustadz (mengisi absensi kelompoknya)</label>
    <label class="centang"><input type="checkbox" name="is_bendahara" value="1" @checked(old('is_bendahara', $u->is_bendahara))> Bendahara (mengelola SPP)</label>
    <label class="centang"><input type="checkbox" name="is_admin" value="1" @checked(old('is_admin', $u->is_admin))> Admin (mengelola semua data)</label>
    <hr style="border:0;border-top:1px solid var(--garis);margin:12px 0">
    <label class="centang"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $u->aktif))> Akun aktif (bisa login)</label>
    @if($u->exists && $u->id === auth()->id())<p class="bantuan">Ini akun Anda sendiri. Peran admin dan status aktif tidak bisa dicabut dari sini.</p>@endif
    <button class="tombol">Simpan</button>
    <a href="{{ route('admin.user.index') }}" style="margin-left:10px">Batal</a>
</form>
@endsection
