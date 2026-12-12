@extends('layouts.app', ['judul' => 'Ganti password'])

@section('isi')
<h1>Ganti password</h1>
<form method="post" action="{{ route('password') }}" class="kartu" style="max-width:420px">
    @csrf
    <div class="medan"><label for="password_lama">Password lama</label><input type="password" id="password_lama" name="password_lama" autocomplete="current-password" required></div>
    <div class="medan"><label for="password">Password baru</label><input type="password" id="password" name="password" autocomplete="new-password" required><div class="bantuan">Minimal 8 karakter.</div></div>
    <div class="medan"><label for="password_confirmation">Ulangi password baru</label><input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
    <button class="tombol">Simpan</button>
</form>
@endsection
