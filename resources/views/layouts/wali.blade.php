<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($judul) ? $judul.' | ' : '' }}Wali Santri {{ config('tpaq.nama_pendek') }}</title>
    <meta name="theme-color" content="#0d5a4a">
    <meta name="robots" content="noindex">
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
@php($r = (string) request()->route()?->getName())
<header class="wali-atas">
    <a class="merek" href="{{ route('wali.beranda') }}"><img src="/logo-128.png" alt="" width="38" height="38"><span>TPAQ Al-Hijrah<small>Portal wali santri</small></span></a>
</header>

<main class="wali-isi">
    @include('partials.pasang-aplikasi')
    @if(session('ok'))<div class="pesan ok" role="status"><x-ikon n="centang" /> <div>{{ session('ok') }}</div></div>@endif
    @if($errors->any())
        <div class="pesan galat" role="alert"><x-ikon n="peringatan" />
            <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        </div>
    @endif
    @yield('isi')
</main>

<nav class="nav-bawah wali-nav" aria-label="Menu utama">
    <a href="{{ route('wali.beranda') }}" class="{{ $r === 'wali.beranda' || $r === 'wali.anak' ? 'aktif' : '' }}"><x-ikon n="rumah" u="22" />Beranda</a>
    <a href="{{ route('wali.info') }}" class="{{ str_starts_with($r, 'wali.info') ? 'aktif' : '' }}"><x-ikon n="toa" u="22" />Pengumuman</a>
    <a href="{{ route('wali.akun') }}" class="{{ $r === 'wali.akun' ? 'aktif' : '' }}"><x-ikon n="kunci" u="22" />Akun</a>
</nav>
</body>
</html>
