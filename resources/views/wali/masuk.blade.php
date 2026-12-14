<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Masuk | Wali Santri {{ config('tpaq.nama_pendek') }}</title>
    <meta name="theme-color" content="#0d5a4a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Wali TPAQ">
    <link rel="manifest" href="/manifest-wali.webmanifest">
    <link rel="icon" href="/logo-64.png" type="image/png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @include('partials.font')
    <link rel="stylesheet" href="/css/app.css?v=16">
</head>
<body class="wali">
<div class="halaman-masuk wali-masuk">
    <div class="kotak-masuk">
        <img class="logo" src="/logo-192.png" alt="Logo TPAQ Al-Hijrah" width="96" height="96">
        <h1>Portal Wali Santri</h1>
        <p class="abu tengah kecil">Lihat absensi, perkembangan belajar, dan SPP ananda.</p>
        @include('partials.pasang-aplikasi')
        @if($errors->any())<div class="pesan galat"><x-ikon n="peringatan" /> <div>{{ $errors->first() }}</div></div>@endif
        <form method="post" action="{{ route('wali.masuk') }}">
            @csrf
            <div class="medan">
                <label for="no_hp">No. HP / WhatsApp</label>
                <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" inputmode="tel" autocomplete="username" placeholder="08xxxxxxxxxx" required autofocus>
            </div>
            <div class="medan">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <label class="centang"><input type="checkbox" name="ingat" value="1" checked> Tetap masuk di HP ini</label>
            <button class="tombol penuh besar" type="submit">Masuk</button>
        </form>
        <p class="kecil abu tengah" style="margin:14px 0 0">Belum punya password atau lupa? Hubungi admin TPAQ lewat WhatsApp.</p>
    </div>
    <a class="kecil" href="{{ route('beranda') }}" style="color:#fff;margin-top:14px;opacity:.85">Kembali ke situs TPAQ</a>
</div>
</body>
</html>
