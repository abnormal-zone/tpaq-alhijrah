<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($judul) ? $judul.' | ' : '' }}Pengurus {{ config('tpaq.nama_pendek') }}</title>
    <meta name="theme-color" content="#0d5a4a">
    <meta name="robots" content="noindex">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/logo-64.png" type="image/png">
    <link rel="apple-touch-icon" href="/logo-192.png">
    <link rel="stylesheet" href="/css/app.css?v=13">
</head>
<body class="app">
@php
    $u = auth()->user();
    $r = (string) request()->route()?->getName();
    $inisial = \App\Support\Format::inisial($u->nama);
    $menu = [];
    $menu[] = ['dasbor', 'Dasbor', 'rumah', $r === 'dasbor', null];
    if ($u->punyaPeran('admin', 'ustadz')) $menu[] = ['absensi.index', 'Absensi', 'centang-kotak', str_starts_with($r, 'absensi.'), null];
    if ($u->is_ustadz) $menu[] = ['kehadiran.index', 'Absen saya', 'lokasi', str_starts_with($r, 'kehadiran.'), null];
    if ($u->is_admin) $menu[] = ['keuangan.index', 'Keuangan', 'dompet', str_starts_with($r, 'keuangan.') || str_starts_with($r, 'spp.') || str_starts_with($r, 'admin.gaji'), null];
    elseif ($u->is_bendahara) $menu[] = ['spp.index', 'SPP', 'dompet', str_starts_with($r, 'spp.'), null];
    if ($u->punyaPeran('admin', 'ustadz')) $menu[] = ['perkembangan.index', 'Perkembangan', 'buku', str_starts_with($r, 'perkembangan.'), null];
    if ($u->is_admin) {
        $menu[] = ['admin.santri.index', 'Santri', 'pengguna', str_starts_with($r, 'admin.santri'), 'Kelola'];
        $baru = \App\Models\Pendaftar::where('status', 'baru')->count();
        $menu[] = ['admin.pendaftar.index', 'Pendaftar'.($baru ? ' ('.$baru.')' : ''), 'dokumen', str_starts_with($r, 'admin.pendaftar'), 'Kelola'];
        $menu[] = ['admin.kelompok.index', 'Kelompok', 'kelompok', str_starts_with($r, 'admin.kelompok'), 'Kelola'];
        $menu[] = ['admin.kehadiran.index', 'Kehadiran ustadz', 'centang', str_starts_with($r, 'admin.kehadiran'), 'Kelola'];
        $menu[] = ['admin.pengumuman.index', 'Pengumuman', 'toa', str_starts_with($r, 'admin.pengumuman'), 'Kelola'];
        $menu[] = ['admin.pesan.index', 'Pesan WhatsApp', 'telepon', str_starts_with($r, 'admin.pesan'), 'Kelola'];
        $menu[] = ['admin.halaman.index', 'Halaman situs', 'dokumen', str_starts_with($r, 'admin.halaman'), 'Pengaturan'];
        $menu[] = ['admin.libur.index', 'Bulan libur', 'libur', str_starts_with($r, 'admin.libur'), 'Pengaturan'];
        $menu[] = ['admin.user.index', 'Akun', 'kunci', str_starts_with($r, 'admin.user'), 'Pengaturan'];
        $menu[] = ['admin.audit.index', 'Log audit', 'riwayat', str_starts_with($r, 'admin.audit'), 'Pengaturan'];
    }
    $utama = array_slice($menu, 0, 3);
    $lain = array_slice($menu, 3);
@endphp
<header class="bilah">
    <div class="wadah" style="max-width:1240px">
        <a class="merek" href="{{ route('dasbor') }}"><img src="/logo-128.png" alt="" width="40" height="40"><span>TPAQ Al-Hijrah<small>Ruang pengurus</small></span></a>
        <details class="menu-akun">
            <summary class="profil">
                <span class="profil-nama">{{ $u->nama }}<small>{{ implode(', ', $u->daftarPeran()) }}</small></span>
                <span class="avatar">{{ $inisial }}</span>
            </summary>
            <div class="tarik">
                <a href="{{ route('password') }}"><x-ikon n="kunci" u="18" /> Ganti password</a>
                <a href="{{ route('beranda') }}"><x-ikon n="situs" u="18" /> Lihat situs</a>
                <form method="post" action="{{ route('keluar') }}">@csrf<button><x-ikon n="keluar" u="18" /> Keluar</button></form>
            </div>
        </details>
    </div>
</header>

<div class="tata">
    <aside class="samping">
        @php($grup = null)
        @foreach($menu as [$rute, $label, $ikon, $aktif, $g])
            @if($g !== $grup)<div class="grup">{{ $g }}</div>@php($grup = $g)@endif
            <a href="{{ route($rute) }}" class="{{ $aktif ? 'aktif' : '' }}"><x-ikon :n="$ikon" u="19" /> {{ $label }}</a>
        @endforeach
    </aside>
    <main>
        <div class="wadah">
            @if(session('ok'))<div class="pesan ok" role="status"><x-ikon n="centang" /> <div>{{ session('ok') }}</div></div>@endif
            @if(session('galat'))<div class="pesan galat" role="alert"><x-ikon n="peringatan" /> <div>{{ session('galat') }}</div></div>@endif
            @if($errors->any())
                <div class="pesan galat" role="alert"><x-ikon n="peringatan" />
                    <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                </div>
            @endif
            @yield('isi')
        </div>
    </main>
</div>

<nav class="nav-bawah" aria-label="Menu utama">
    @foreach($utama as [$rute, $label, $ikon, $aktif])
        <a href="{{ route($rute) }}" class="{{ $aktif ? 'aktif' : '' }}"><x-ikon :n="$ikon" u="22" />{{ $label }}</a>
    @endforeach
    @if(count($lain))
        <details>
            <summary class="{{ collect($lain)->contains(fn ($m) => $m[3]) ? 'aktif' : '' }}"><x-ikon n="menu" u="22" />Lainnya</summary>
            <div class="lembar">
                @foreach($lain as [$rute, $label, $ikon, $aktif])
                    <a href="{{ route($rute) }}" class="{{ $aktif ? 'aktif' : '' }}"><x-ikon :n="$ikon" u="22" />{{ $label }}</a>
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
