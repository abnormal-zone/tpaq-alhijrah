<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($judul) ? $judul.' | ' : '' }}{{ config('tpaq.nama_pendek') }}</title>
    <meta name="description" content="{{ config('tpaq.nama') }}. Pembinaan akhlak, fiqh dasar, dan baca tulis Al-Qur'an. {{ config('tpaq.jadwal') }}.">
    <meta name="theme-color" content="#0f6b4f">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/ikon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css?v=1">
</head>
<body>
<header class="kepala">
    <div class="wadah">
        <a class="merek" href="{{ route('beranda') }}">TPAQ Al-Hijrah<small>Taman Pendidikan Akhlak Al-Qur'an</small></a>
        <button class="nav-tombol" type="button" onclick="document.getElementById('nav').classList.toggle('buka')" aria-controls="nav">Menu</button>
    </div>
</header>
<nav class="nav" id="nav">
    <div class="wadah">
        @php($r = request()->route()?->getName())
        <a href="{{ route('beranda') }}" class="{{ $r === 'beranda' ? 'aktif' : '' }}">Beranda</a>
        <a href="{{ route('tentang') }}" class="{{ $r === 'tentang' ? 'aktif' : '' }}">Tentang</a>
        <a href="{{ route('pengumuman') }}" class="{{ str_starts_with((string) $r, 'pengumuman') ? 'aktif' : '' }}">Pengumuman</a>
        <a href="{{ route('pendaftaran') }}" class="{{ $r === 'pendaftaran' ? 'aktif' : '' }}">Pendaftaran</a>
        <a href="{{ route('kontak') }}" class="{{ $r === 'kontak' ? 'aktif' : '' }}">Kontak dan FAQ</a>
        @auth
            <a href="{{ route('dasbor') }}">Dasbor</a>
        @else
            <a href="{{ route('login') }}">Masuk pengurus</a>
        @endauth
    </div>
</nav>

@yield('hero')

<main>
    <div class="wadah">
        @yield('isi')
    </div>
</main>

<footer class="kaki">
    <div class="wadah">
        <strong>{{ config('tpaq.nama') }}</strong><br>
        {{ config('tpaq.jadwal') }}.<br>
        <a href="{{ route('kontak') }}">Hubungi kami</a>
    </div>
</footer>
</body>
</html>
