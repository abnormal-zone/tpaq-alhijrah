@extends('layouts.publik', ['judul' => 'Masuk pengurus'])

@section('penuh')
<div class="halaman-masuk">
    <div class="kotak-masuk">
        <img class="logo" src="/logo-192.png" alt="Logo TPAQ Al-Hijrah" width="96" height="96">
        <h1>Masuk pengurus</h1>
        <p class="abu tengah kecil">Untuk ustadz, ustadzah, bendahara, dan admin.</p>
        @if($errors->any())<div class="pesan galat"><x-ikon n="peringatan" /> <div>{{ $errors->first() }}</div></div>@endif
        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="medan">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" required autofocus>
            </div>
            <div class="medan">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <label class="centang"><input type="checkbox" name="ingat" value="1"> Ingat saya di HP ini</label>
            <button class="tombol penuh besar" type="submit">Masuk</button>
        </form>
        <p class="kecil abu tengah" style="margin:14px 0 0">Lupa password? Minta admin untuk mengatur ulang.</p>
    </div>
</div>
@endsection
