@extends('layouts.wali', ['judul' => 'Akun'])

@section('isi')
<h1>Akun</h1>
<div class="kartu">
    <div class="anak-kepala">
        <span class="avatar besar">{{ \App\Support\Format::inisial($wali->nama) }}</span>
        <div class="isi"><strong>{{ $wali->nama }}</strong><span>{{ $wali->no_tampil }}</span></div>
    </div>
</div>

<form method="post" action="{{ route('wali.akun') }}" class="kartu">
    @csrf
    <h2 style="margin-top:0">Ganti password</h2>
    <div class="medan"><label for="password_lama">Password lama</label><input type="password" id="password_lama" name="password_lama" autocomplete="current-password" required></div>
    <div class="medan"><label for="password">Password baru</label><input type="password" id="password" name="password" autocomplete="new-password" minlength="6" required>
        <div class="bantuan">Minimal 6 karakter.</div></div>
    <div class="medan"><label for="password_confirmation">Ulangi password baru</label><input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
    <button class="tombol penuh">Simpan password</button>
</form>

<form method="post" action="{{ route('wali.keluar') }}">
    @csrf
    <button class="tombol sekunder penuh"><x-ikon n="keluar" u="18" /> Keluar</button>
</form>
<p class="kecil abu tengah" style="margin-top:14px">Nama atau nomor HP keliru? Hubungi admin TPAQ.</p>
@endsection
