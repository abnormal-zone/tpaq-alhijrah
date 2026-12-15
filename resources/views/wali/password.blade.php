@extends('layouts.wali', ['judul' => 'Ubah password'])

@section('isi')
<a class="kembali" href="{{ route('wali.profil') }}"><x-ikon n="panah" u="16" /> Profil</a>
<form method="post" action="{{ route('wali.password') }}" class="kartu">
    @csrf
    <h1 style="margin-top:0">Ubah password</h1>
    <div class="medan"><label for="password_lama">Password lama</label><input type="password" id="password_lama" name="password_lama" autocomplete="current-password" required></div>
    <div class="medan"><label for="password">Password baru</label><input type="password" id="password" name="password" autocomplete="new-password" minlength="6" required>
        <div class="bantuan">Minimal 6 karakter.</div></div>
    <div class="medan"><label for="password_confirmation">Ulangi password baru</label><input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
    <button class="tombol penuh">Simpan password</button>
</form>
@endsection
