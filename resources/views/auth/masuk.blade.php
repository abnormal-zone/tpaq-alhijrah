@extends('layouts.publik', ['judul' => 'Masuk pengurus'])

@section('isi')
<div style="max-width:420px;margin:0 auto">
    <h1>Masuk pengurus</h1>
    <p class="abu">Untuk ustadz, bendahara, dan admin.</p>
    @if($errors->any())<div class="pesan galat">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('login') }}" class="kartu">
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
        <button class="tombol penuh" type="submit">Masuk</button>
    </form>
    <p class="kecil abu">Lupa password? Minta admin untuk mengatur ulang.</p>
</div>
@endsection
