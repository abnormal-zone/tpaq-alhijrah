<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($judul) ? $judul.' | ' : '' }}Pengurus {{ config('tpaq.nama_pendek') }}</title>
    <meta name="theme-color" content="#0f6b4f">
    <meta name="robots" content="noindex">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/ikon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css?v=1">
</head>
<body>
@php($u = auth()->user())
@php($r = (string) request()->route()?->getName())
<div class="bilah">
    <div class="wadah">
        <a class="merek" href="{{ route('dasbor') }}" style="text-decoration:none">TPAQ Al-Hijrah</a>
        <div class="kecil" style="text-align:right">
            {{ $u->nama }}<br>
            <a href="{{ route('password') }}">Password</a> ·
            <form method="post" action="{{ route('keluar') }}" style="display:inline">@csrf<button class="tautan-polos">Keluar</button></form>
        </div>
    </div>
</div>
<nav class="menu-app">
    <a href="{{ route('dasbor') }}" class="{{ $r === 'dasbor' ? 'aktif' : '' }}">Dasbor</a>
    @if($u->punyaPeran('admin', 'ustadz'))
        <a href="{{ route('absensi.index') }}" class="{{ str_starts_with($r, 'absensi.') ? 'aktif' : '' }}">Absensi</a>
    @endif
    @if($u->punyaPeran('admin', 'bendahara'))
        <a href="{{ route('spp.index') }}" class="{{ str_starts_with($r, 'spp.') ? 'aktif' : '' }}">SPP</a>
    @endif
    @if($u->is_admin)
        <a href="{{ route('admin.santri.index') }}" class="{{ str_starts_with($r, 'admin.santri') ? 'aktif' : '' }}">Santri</a>
        <a href="{{ route('admin.kelompok.index') }}" class="{{ str_starts_with($r, 'admin.kelompok') ? 'aktif' : '' }}">Kelompok</a>
        <a href="{{ route('admin.pengumuman.index') }}" class="{{ str_starts_with($r, 'admin.pengumuman') ? 'aktif' : '' }}">Pengumuman</a>
        <a href="{{ route('admin.halaman.index') }}" class="{{ str_starts_with($r, 'admin.halaman') ? 'aktif' : '' }}">Halaman situs</a>
        <a href="{{ route('admin.libur.index') }}" class="{{ str_starts_with($r, 'admin.libur') ? 'aktif' : '' }}">Bulan libur</a>
        <a href="{{ route('admin.user.index') }}" class="{{ str_starts_with($r, 'admin.user') ? 'aktif' : '' }}">Akun</a>
        <a href="{{ route('admin.audit.index') }}" class="{{ str_starts_with($r, 'admin.audit') ? 'aktif' : '' }}">Log audit</a>
    @endif
    <a href="{{ route('beranda') }}">Situs</a>
</nav>
<main>
    <div class="wadah">
        @if(session('ok'))<div class="pesan ok" role="status">{{ session('ok') }}</div>@endif
        @if(session('galat'))<div class="pesan galat" role="alert">{{ session('galat') }}</div>@endif
        @if($errors->any())
            <div class="pesan galat" role="alert">
                @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif
        @yield('isi')
    </div>
</main>
</body>
</html>
