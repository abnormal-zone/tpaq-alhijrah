<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($judul) ? $judul.' | ' : '' }}{{ config('tpaq.nama_pendek') }}</title>
    <meta name="description" content="{{ config('tpaq.nama') }}. Pembinaan akhlak, fiqh dasar, dan baca tulis Al-Qur'an. {{ config('tpaq.jadwal') }}.">
    <meta name="theme-color" content="#063b36">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/logo-64.png" type="image/png">
    <link rel="apple-touch-icon" href="/logo-192.png">
    @include('partials.font')
    <link rel="stylesheet" href="/css/app.css?v=16">
</head>
<body>
@php($r = (string) request()->route()?->getName())
<header class="kepala">
    <div class="wadah">
        <a class="merek" href="{{ route('beranda') }}"><img src="/logo-128.png" alt="" width="40" height="40"><span>TPAQ Al-Hijrah<small>Taman Pendidikan Akhlak dan Al-Qur'an</small></span></a>
        <button class="nav-tombol" type="button" onclick="document.getElementById('nav').classList.toggle('buka')" aria-controls="nav"><x-ikon n="menu" u="18" /> Menu</button>
        <nav class="nav" id="nav">
            <a href="{{ route('beranda') }}" class="{{ $r === 'beranda' ? 'aktif' : '' }}">Beranda</a>
            <a href="{{ route('tentang') }}" class="{{ $r === 'tentang' ? 'aktif' : '' }}">Tentang</a>
            <a href="{{ route('pengumuman') }}" class="{{ str_starts_with($r, 'pengumuman') ? 'aktif' : '' }}">Pengumuman</a>
            <a href="{{ route('pendaftaran') }}" class="{{ $r === 'pendaftaran' || str_starts_with($r, 'daftar') ? 'aktif' : '' }}">Pendaftaran</a>
            <a href="{{ route('kontak') }}" class="{{ $r === 'kontak' ? 'aktif' : '' }}">Kontak</a>
            <a href="{{ route('wali.masuk') }}">Portal wali</a>
            @auth
                <a class="tombol-nav" href="{{ route('dasbor') }}">Dasbor</a>
            @else
                <a class="tombol-nav" href="{{ route('login') }}">Masuk pengurus</a>
            @endauth
        </nav>
    </div>
</header>

@yield('hero')

@hasSection('isi')
<main>
    <div class="wadah">
        @yield('isi')
    </div>
</main>
@endif

@yield('penuh')

<footer class="kaki">
    <div class="wadah">
        <div class="grid grid-3">
            <div>
                <div class="merek" style="margin-bottom:10px"><img src="/logo-128.png" alt="" width="40" height="40"><span>TPAQ Al-Hijrah</span></div>
                <p>{{ config('tpaq.nama') }}. Membina akhlak dan kecintaan pada Al-Qur'an sejak dini.</p>
                <p><x-ikon n="lokasi" u="16" /> {{ config('tpaq.lokasi') }}</p>
            </div>
            <div>
                <strong>Jadwal</strong>
                <p style="margin-top:6px">{{ config('tpaq.jadwal') }}.<br>Santri datang pukul 16.50 WITA.<br>{{ config('tpaq.jenjang') }}.</p>
            </div>
            <div>
                <strong>Tautan</strong>
                <ul style="margin-top:6px">
                    <li><a href="{{ route('pendaftaran') }}">Cara mendaftar</a></li>
                    <li><a href="{{ route('daftar') }}">Formulir pendaftaran online</a></li>
                    <li><a href="{{ route('tata-tertib') }}">Tata tertib santri</a></li>
                    <li><a href="{{ route('pengumuman') }}">Pengumuman</a></li>
                    <li><a href="{{ route('kontak') }}">Kontak dan FAQ</a></li>
                </ul>
            </div>
        </div>
        <div class="kaki-bawah">© {{ date('Y') }} {{ config('tpaq.nama') }}</div>
    </div>
</footer>
</body>
</html>
