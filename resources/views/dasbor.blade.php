@extends('layouts.app', ['judul' => 'Dasbor'])
@php($F = \App\Support\Format::class)

@section('isi')
<section class="salam">
    <p>{{ $F::tanggal(today(), true) }}</p>
    <h1>Assalamu'alaikum, {{ $user->nama }}</h1>
    <div class="peran">@foreach($user->daftarPeran() as $p)<span>{{ $p }}</span>@endforeach</div>
</section>

@isset($kelompokSaya)
    <div class="kartu-judul"><h2 style="margin:0">Absensi malam ini</h2></div>
    @forelse($kelompokSaya as $k)
        <div class="kartu" style="display:flex;justify-content:space-between;align-items:center;gap:12px">
            <div style="display:flex;gap:12px;align-items:center;min-width:0">
                <span class="lingkar" style="background:{{ $k->sudahAbsen ? 'var(--hijau-muda)' : 'var(--emas-muda)' }};color:{{ $k->sudahAbsen ? 'var(--hijau)' : '#8a6a00' }}"><x-ikon :n="$k->sudahAbsen ? 'centang' : 'jam'" /></span>
                <div style="min-width:0">
                    <strong style="color:var(--hijau-gelap)">{{ $k->nama }}</strong><br>
                    @if($k->sudahAbsen)<span class="lencana hijau">Sudah diisi</span>@else<span class="lencana kuning">Belum diisi</span>@endif
                </div>
            </div>
            <a class="tombol {{ $k->sudahAbsen ? 'sekunder' : '' }}" href="{{ route('absensi.form', $k) }}">{{ $k->sudahAbsen ? 'Lihat' : 'Isi absensi' }}</a>
        </div>
    @empty
        <div class="kartu kosong"><span class="lingkar"><x-ikon n="kelompok" /></span>Anda belum ditunjuk sebagai pengampu kelompok. Hubungi admin.</div>
    @endforelse
@endisset

@isset($belumAbsen)
    @if($pendaftarBaru)
        <a class="pesan info" href="{{ route('admin.pendaftar.index') }}" style="text-decoration:none"><x-ikon n="dokumen" /> <div><strong>{{ $pendaftarBaru }} pendaftar baru</strong> dari formulir online menunggu diperiksa.</div></a>
    @endif
    <div class="grid grid-4" style="margin-top:4px">
        <div class="statistik"><span class="lingkar"><x-ikon n="pengguna" /></span><div class="angka">{{ $jumlahSantri }}</div><div class="ket">Santri aktif</div></div>
        <div class="statistik"><span class="lingkar biru"><x-ikon n="kelompok" /></span><div class="angka">{{ $jumlahKelompok }}</div><div class="ket">Kelompok aktif</div></div>
        <div class="statistik"><span class="lingkar emas"><x-ikon n="centang-kotak" /></span><div class="angka">{{ $jumlahKelompok - $belumAbsen->count() }}/{{ $jumlahKelompok }}</div><div class="ket">Sudah absen hari ini</div></div>
        @isset($santriMenunggak)
            <div class="statistik"><span class="lingkar merah"><x-ikon n="dompet" /></span><div class="angka">{{ $santriMenunggak }}</div><div class="ket">Santri menunggak</div></div>
        @endisset
    </div>

    <div class="kartu tabel" style="margin-top:16px">
        <div class="kartu-judul" style="padding:14px 16px 0"><h3>Belum mengisi absensi hari ini</h3><span class="lencana {{ $belumAbsen->isEmpty() ? 'hijau' : 'kuning' }}">{{ $belumAbsen->count() }} kelompok</span></div>
        @if(! $hariKegiatan)<div style="padding:0 16px"><div class="pesan info"><x-ikon n="libur" /> <div>Hari ini bukan hari kegiatan (Senin sampai Jumat).</div></div></div>@endif
        @forelse($belumAbsen as $k)
            <a class="baris-daftar" href="{{ route('absensi.form', $k) }}">
                <span class="avatar">{{ $F::inisial($k->ustadz?->nama ?? $k->nama) }}</span>
                <div class="isi"><strong>{{ $k->nama }}</strong><span>{{ $k->ustadz?->nama ?? 'Belum ada pengampu' }}</span></div>
                <x-ikon n="panah" u="18" c="panah" />
            </a>
        @empty
            <div class="kosong"><span class="lingkar"><x-ikon n="centang" /></span>Semua kelompok sudah mengisi absensi.</div>
        @endforelse
    </div>
@endisset

@isset($tagihanBulanIni)
    @php($persen = $tagihanBulanIni ? round($lunasBulanIni / $tagihanBulanIni * 100) : 0)
    <div class="kartu">
        <div class="kartu-judul"><h3>SPP {{ $F::bulan(now()->format('Y-m')) }}</h3><a class="tombol kecil" href="{{ route('spp.index') }}"><x-ikon n="plus" u="16" /> Catat bayar</a></div>
        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:8px">
            <span><span class="angka">{{ $lunasBulanIni }}</span> <span class="abu">dari {{ $tagihanBulanIni }} lunas</span></span>
            <strong style="color:var(--hijau)">{{ $persen }}%</strong>
        </div>
        <div class="progres"><span style="width:{{ $persen }}%"></span></div>
        @unless(isset($belumAbsen))
            <p class="kecil abu" style="margin:10px 0 0">{{ $santriMenunggak }} santri masih punya tunggakan. <a href="{{ route('spp.tunggakan') }}">Lihat daftar</a></p>
        @endunless
    </div>
@endisset

<div class="kartu tabel">
    <div class="kartu-judul" style="padding:14px 16px 0"><h3>Info internal</h3></div>
    @forelse($info as $p)
        <a class="baris-daftar" href="{{ route('info.detail', $p) }}">
            <span class="lingkar" style="width:38px;height:38px;background:var(--emas-muda);color:#8a6a00"><x-ikon n="toa" u="18" /></span>
            <div class="isi"><strong>{{ $p->judul }}</strong><span>{{ $F::tanggal($p->terbit_pada) }}</span></div>
            <x-ikon n="panah" u="18" c="panah" />
        </a>
    @empty
        <div class="kosong">Belum ada info internal.</div>
    @endforelse
</div>
@endsection
