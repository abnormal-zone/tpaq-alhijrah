@extends('layouts.publik', ['judul' => 'Pemasangan awal'])

@section('isi')
<div style="max-width:460px;margin:0 auto">
    <h1>Buat akun admin pertama</h1>
    <p class="abu">Halaman ini hanya muncul sekali, sebelum ada akun apa pun.</p>
    @if($errors->any())
        <div class="pesan galat">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <form method="post" action="{{ route('pasang') }}" class="kartu">
        @csrf
        <div class="medan">
            <label for="token">Token pemasangan</label>
            <input type="password" id="token" name="token" required>
            <div class="bantuan">Isi dengan nilai TPAQ_SETUP_TOKEN di file .env.</div>
        </div>
        <div class="medan"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="{{ old('nama') }}" required></div>
        <div class="medan"><label for="username">Username</label><input type="text" id="username" name="username" value="{{ old('username') }}" autocapitalize="none" required></div>
        <div class="medan"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="new-password" required><div class="bantuan">Minimal 8 karakter.</div></div>
        <div class="medan"><label for="password_confirmation">Ulangi password</label><input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
        <button class="tombol penuh">Buat akun admin</button>
    </form>
</div>
@endsection
