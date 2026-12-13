<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($judul) ? $judul.' | ' : '' }}Pengurus {{ config('tpaq.nama_pendek') }}</title>
    <meta name="theme-color" content="#eef2f0">
    <meta name="robots" content="noindex">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/logo-64.png" type="image/png">
    <link rel="apple-touch-icon" href="/logo-192.png">
    @include('partials.font')
    <link rel="stylesheet" href="/css/app.css?v=15">
</head>
<body class="app">
@php
    $u = auth()->user();
    $r = (string) request()->route()?->getName();
    $inisial = \App\Support\Format::inisial($u->nama);
    $menu = \App\Support\Menu::untuk($u, $r);
    $kini = collect($menu)->firstWhere('aktif', true);
    $utama = array_slice($menu, 0, 3);
    $lain = array_slice($menu, 3);
@endphp
<div class="bingkai">
    <aside class="rel" aria-label="Menu">
        <a class="rel-logo" href="{{ route('dasbor') }}" title="{{ config('tpaq.nama_pendek') }}"><img src="/logo-128.png" alt="{{ config('tpaq.nama_pendek') }}" width="44" height="44"></a>
        <nav class="rel-menu">
            @foreach($menu as $m)
                <a href="{{ route($m['rute']) }}" class="{{ $m['aktif'] ? 'aktif' : '' }}" @if($m['aktif']) aria-current="page" @endif>
                    <span class="rel-ikon"><x-ikon :n="$m['ikon']" u="21" />@if($m['angka'])<i class="titik-angka">{{ $m['angka'] }}</i>@endif</span>
                    <span class="rel-label">{{ $m['label'] }}</span>
                </a>
            @endforeach
        </nav>
        <form method="post" action="{{ route('keluar') }}" class="rel-keluar">@csrf<button title="Keluar"><x-ikon n="keluar" u="20" /><span class="rel-label">Keluar</span></button></form>
    </aside>

    <div class="utama">
        <header class="bilah-atas">
            <a class="merek-hp" href="{{ route('dasbor') }}"><img src="/logo-128.png" alt="" width="36" height="36"><span>TPAQ Al-Hijrah<small>Ruang pengurus</small></span></a>
            @if($u->is_admin)
                <form class="cari-atas" method="get" action="{{ route('admin.santri.index') }}" role="search">
                    <x-ikon n="cari" u="18" />
                    <input type="search" name="cari" placeholder="Cari santri..." aria-label="Cari santri" value="{{ $r === 'admin.santri.index' ? request('cari') : '' }}">
                    <input type="hidden" name="status" value="semua">
                </form>
            @else
                <div class="sapa-atas">{{ \App\Support\Format::tanggal(today(), true) }}</div>
            @endif
            <div class="bilah-kanan">
                @if($u->is_admin)<a class="tombol tombol-atas" href="{{ route('admin.santri.create') }}"><x-ikon n="plus" u="18" /> <span>Tambah santri</span></a>@endif
                <a class="ikon-atas" href="{{ route('beranda') }}" title="Lihat situs" target="_blank"><x-ikon n="situs" u="20" /></a>
                <details class="menu-akun">
                    <summary class="profil">
                        <span class="avatar">{{ $inisial }}</span>
                        <span class="profil-nama">{{ $u->nama }}<small>{{ implode(', ', $u->daftarPeran()) }}</small></span>
                    </summary>
                    <div class="tarik">
                        <a href="{{ route('password') }}"><x-ikon n="kunci" u="18" /> Ganti password</a>
                        <a href="{{ route('beranda') }}"><x-ikon n="situs" u="18" /> Lihat situs</a>
                        <form method="post" action="{{ route('keluar') }}">@csrf<button><x-ikon n="keluar" u="18" /> Keluar</button></form>
                    </div>
                </details>
            </div>
        </header>

        <main>
            @if(session('ok'))<div class="pesan ok" role="status"><x-ikon n="centang" /> <div>{{ session('ok') }}</div></div>@endif
            @if(session('galat'))<div class="pesan galat" role="alert"><x-ikon n="peringatan" /> <div>{{ session('galat') }}</div></div>@endif
            @if($errors->any())
                <div class="pesan galat" role="alert"><x-ikon n="peringatan" />
                    <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                </div>
            @endif
            @if($kini && count($kini['tab']) > 1)
                <nav class="tab-kategori" aria-label="{{ $kini['label'] }}">
                    @foreach($kini['tab'] as $t)
                        <a href="{{ route($t['rute']) }}" class="{{ $t['aktif'] ? 'aktif' : '' }}" @if($t['aktif']) aria-current="page" @endif>{{ $t['label'] }}@if($t['angka']) <span class="angka-menu">{{ $t['angka'] }}</span>@endif</a>
                    @endforeach
                </nav>
            @endif
            @yield('isi')
        </main>
    </div>
</div>

<nav class="nav-bawah" aria-label="Menu utama">
    @foreach($utama as $m)
        <a href="{{ route($m['rute']) }}" class="{{ $m['aktif'] ? 'aktif' : '' }}"><x-ikon :n="$m['ikon']" u="22" />{{ $m['label'] }}</a>
    @endforeach
    @if(count($lain))
        <details>
            <summary class="{{ collect($lain)->contains('aktif', true) ? 'aktif' : '' }}"><x-ikon n="menu" u="22" />Lainnya</summary>
            <div class="lembar">
                @foreach($lain as $m)
                    <a href="{{ route($m['rute']) }}" class="{{ $m['aktif'] ? 'aktif' : '' }}"><x-ikon :n="$m['ikon']" u="22" />{{ $m['label'] }}@if($m['angka']) ({{ $m['angka'] }})@endif</a>
                @endforeach
            </div>
        </details>
    @else
        <a href="{{ route('password') }}" class="{{ $r === 'password' ? 'aktif' : '' }}"><x-ikon n="kunci" u="22" />Akun</a>
    @endif
</nav>
<script>
// Tutup menu tarik saat mengetuk di luar.
document.addEventListener('click', function (e) {
    document.querySelectorAll('details[open]').forEach(function (d) {
        if ((d.classList.contains('menu-akun') || d.closest('.nav-bawah')) && !d.contains(e.target)) d.removeAttribute('open');
    });
});
</script>
</body>
</html>
