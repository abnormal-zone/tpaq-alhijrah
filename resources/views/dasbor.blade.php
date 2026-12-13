@extends('layouts.app', ['judul' => 'Dasbor'])
@php($F = \App\Support\Format::class)

@section('isi')
<div class="kepala-halaman">
    <div><h1>Assalamu'alaikum, {{ $user->nama }}</h1><p>{{ $F::tanggal(today(), true) }} · {{ implode(', ', $user->daftarPeran()) }}</p></div>
</div>

@isset($belumAbsen)
    @if($pendaftarBaru)
        <a class="pesan info" href="{{ route('admin.pendaftar.index') }}" style="text-decoration:none"><x-ikon n="dokumen" /> <div><strong>{{ $pendaftarBaru }} pendaftar baru</strong> dari formulir online menunggu diperiksa.</div></a>
    @endif
@endisset

<div class="dasbor">
<div class="dasbor-kiri">

@if(isset($grafik) && $grafik->count() > 1)
    <?php
        // Grafik area: kas masuk dan keluar enam bulan terakhir.
        $W = 640; $H = 220; $kiri = 44; $bawah = 26; $atas = 10;
        $maks = max(1, $grafik->max('masuk'), $grafik->max('keluar'));
        $langkah = pow(10, max(0, floor(log10($maks))));
        $maks = ceil($maks / $langkah) * $langkah;
        $n = $grafik->count();
        $x = fn ($i) => $kiri + ($W - $kiri - 8) * ($n > 1 ? $i / ($n - 1) : .5);
        $y = fn ($v) => $atas + ($H - $atas - $bawah) * (1 - $v / $maks);
        $jalur = function ($kunci) use ($grafik, $x, $y, $n, $H, $bawah) {
            $p = $grafik->values()->map(fn ($g, $i) => [$x($i), $y($g[$kunci])])->all();
            $d = 'M'.round($p[0][0], 1).','.round($p[0][1], 1);
            for ($i = 1; $i < $n; $i++) {
                $cx = ($p[$i - 1][0] + $p[$i][0]) / 2;
                $d .= ' C'.round($cx, 1).','.round($p[$i - 1][1], 1).' '.round($cx, 1).','.round($p[$i][1], 1).' '.round($p[$i][0], 1).','.round($p[$i][1], 1);
            }
            $alas = $H - $bawah;
            return [$d, $d.' L'.round($p[$n - 1][0], 1).','.$alas.' L'.round($p[0][0], 1).','.$alas.' Z'];
        };
        [$garisMasuk, $areaMasuk] = $jalur('masuk');
        [$garisKeluar, $areaKeluar] = $jalur('keluar');
        $singkat = fn ($v) => $v >= 1000000 ? rtrim(rtrim(number_format($v / 1000000, 1, ',', ''), '0'), ',').' jt' : ($v >= 1000 ? round($v / 1000).' rb' : $v);
    ?>
    <div class="kartu">
        <div class="kartu-judul">
            <h3>Arus kas 6 bulan</h3>
            <div class="legenda"><span><i style="background:var(--emas)"></i>Masuk</span><span><i style="background:#e2735f"></i>Keluar</span></div>
        </div>
        <svg class="grafik-area" viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Grafik kas masuk dan keluar">
            @for($t = 0; $t <= 4; $t++)
                @php($v = $maks * $t / 4)
                <line x1="{{ $kiri }}" x2="{{ $W }}" y1="{{ round($y($v), 1) }}" y2="{{ round($y($v), 1) }}" stroke="#edf1ef" />
                <text x="0" y="{{ round($y($v), 1) + 4 }}">{{ $singkat($v) }}</text>
            @endfor
            <path d="{{ $areaMasuk }}" fill="var(--emas)" fill-opacity=".8" />
            <path d="{{ $areaKeluar }}" fill="#e2735f" fill-opacity=".8" />
            @foreach($grafik as $i => $g)
                <text x="{{ round($x($i), 1) }}" y="{{ $H - 6 }}" text-anchor="middle">{{ mb_substr($F::bulan($g['bulan']), 0, 3) }}</text>
            @endforeach
        </svg>
    </div>
@endif

@isset($kelompokSaya)
    <div class="kartu tabel">
        <div class="kartu-judul"><h3>Absensi malam ini</h3></div>
        @forelse($kelompokSaya as $k)
            <div class="baris-daftar">
                <span class="lingkar" style="width:40px;height:40px;background:{{ $k->sudahAbsen ? 'var(--hijau-muda)' : 'var(--emas-muda)' }};color:{{ $k->sudahAbsen ? 'var(--hijau)' : '#8a6a00' }}"><x-ikon :n="$k->sudahAbsen ? 'centang' : 'jam'" u="20" /></span>
                <div class="isi"><strong>{{ $k->nama }}</strong>
                    @if($k->sudahAbsen)<span class="lencana hijau">Sudah diisi</span>@else<span class="lencana kuning">Belum diisi</span>@endif
                </div>
                <a class="tombol kecil {{ $k->sudahAbsen ? 'sekunder' : '' }}" href="{{ route('absensi.form', $k) }}">{{ $k->sudahAbsen ? 'Lihat' : 'Isi absensi' }}</a>
            </div>
        @empty
            <div class="kosong"><span class="lingkar"><x-ikon n="kelompok" /></span>Anda belum ditunjuk sebagai pengampu kelompok. Hubungi admin.</div>
        @endforelse
    </div>
@endisset

<div class="grid {{ isset($belumAbsen) && isset($tagihanBulanIni) ? 'grid-2' : '' }}" style="align-items:start">
@isset($belumAbsen)
    <div class="kartu tabel">
        <div class="kartu-judul"><h3>Belum absen hari ini</h3><span class="lencana {{ $belumAbsen->isEmpty() ? 'hijau' : 'kuning' }}">{{ $belumAbsen->count() }} kelompok</span></div>
        @if(! $hariKegiatan)<div style="padding:0 20px 14px" class="kecil abu">Hari ini bukan hari kegiatan (Senin sampai Jumat).</div>@endif
        @forelse($belumAbsen->take(5) as $k)
            <a class="baris-daftar" href="{{ route('absensi.form', $k) }}">
                <span class="avatar">{{ $F::inisial($k->ustadz?->nama ?? $k->nama) }}</span>
                <div class="isi"><strong>{{ $k->nama }}</strong><span>{{ $k->ustadz?->nama ?? 'Belum ada pengampu' }}</span></div>
                <x-ikon n="panah" u="18" c="panah" />
            </a>
        @empty
            <div class="kosong"><span class="lingkar"><x-ikon n="centang" /></span>Semua kelompok sudah mengisi absensi.</div>
        @endforelse
        @if($belumAbsen->count() > 5)<div class="kecil abu" style="padding:10px 20px 14px">dan {{ $belumAbsen->count() - 5 }} kelompok lain</div>@endif
    </div>
@endisset

@isset($tagihanBulanIni)
    @php($persen = $tagihanBulanIni ? round($lunasBulanIni / $tagihanBulanIni * 100) : 0)
    <div class="kartu">
        <div class="kartu-judul"><h3>SPP {{ $F::bulan(now()->format('Y-m')) }}</h3><a class="tombol kecil" href="{{ route('spp.index') }}"><x-ikon n="plus" u="16" /> Catat bayar</a></div>
        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:10px">
            <span><span class="angka">{{ $lunasBulanIni }}</span> <span class="abu">dari {{ $tagihanBulanIni }} lunas</span></span>
            <strong style="color:var(--hijau)">{{ $persen }}%</strong>
        </div>
        <div class="progres"><span style="width:{{ $persen }}%"></span></div>
        <p class="kecil abu" style="margin:12px 0 0">{{ $santriMenunggak }} santri masih punya tunggakan. <a href="{{ route('spp.tunggakan') }}">Lihat daftar</a></p>
    </div>
@endisset
</div>

<div class="kartu tabel">
    <div class="kartu-judul"><h3>Info internal</h3></div>
    @forelse($info as $p)
        <a class="baris-daftar" href="{{ route('info.detail', $p) }}">
            <span class="lingkar" style="width:40px;height:40px;background:var(--emas-muda);color:#8a6a00"><x-ikon n="toa" u="18" /></span>
            <div class="isi"><strong>{{ $p->judul }}</strong><span>{{ $F::tanggal($p->terbit_pada) }}</span></div>
            <x-ikon n="panah" u="18" c="panah" />
        </a>
    @empty
        <div class="kosong">Belum ada info internal.</div>
    @endforelse
</div>
</div>

@isset($belumAbsen)
<div class="dasbor-kanan">
    @isset($kas)
        <a class="sorot emas" href="{{ route('keuangan.index') }}">
            <span class="lingkar"><x-ikon n="dompet" /></span>
            <small>Saldo kas</small>
            <b>{{ $F::rupiah($kas['saldo_akhir']) }}</b>
            <span>Bulan lalu {{ $F::rupiah($kasLalu['saldo_akhir']) }}</span>
        </a>
        <a class="sorot abu" href="{{ route('keuangan.kas') }}">
            <span class="lingkar"><x-ikon n="timbangan" /></span>
            <small>Pengeluaran bulan ini</small>
            <b>{{ $F::rupiah($kas['keluar']) }}</b>
            <span>Bulan lalu {{ $F::rupiah($kasLalu['keluar']) }}</span>
        </a>
    @endisset
    <div class="kartu">
        <div class="kartu-judul" style="margin-bottom:4px"><h3>Ringkasan hari ini</h3></div>
        <div class="rincian">
            <div><small>Santri aktif</small><b>{{ $jumlahSantri }}</b></div>
            <div><small>Kelompok aktif</small><b>{{ $jumlahKelompok }}</b></div>
            <div><small>Kelompok sudah absen</small><b>{{ $jumlahKelompok - $belumAbsen->count() }}/{{ $jumlahKelompok }}</b></div>
            <div><small>Ustadz hadir</small><b>{{ $ustadzHadir }}/{{ $jumlahUstadz }}</b></div>
            <div><small>Santri menunggak</small><b>{{ $santriMenunggak ?? 0 }}</b></div>
            <div><small>Pendaftar baru</small><b>{{ $pendaftarBaru }}</b></div>
        </div>
    </div>
</div>
@endisset
</div>
@endsection
