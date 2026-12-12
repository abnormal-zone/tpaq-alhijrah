@extends('layouts.publik')
@php($F = \App\Support\Format::class)
@php($ikonProgram = ['Pembinaan Akhlak' => 'hati', 'Pemahaman Fiqh Dasar' => 'timbangan', "Pembinaan Baca Tulis Al-Qur'an" => 'buku'])
@php($ketProgram = [
    'Pembinaan Akhlak' => 'Adab kepada orang tua, guru, dan teman. Dibiasakan lewat kisah, teladan, dan praktik harian.',
    'Pemahaman Fiqh Dasar' => 'Thaharah, wudhu, shalat, dan ibadah sehari-hari, disesuaikan dengan usia santri.',
    "Pembinaan Baca Tulis Al-Qur'an" => "Dari mengenal huruf hijaiyah sampai lancar membaca dan menulis Al-Qur'an dengan tajwid.",
])

@section('hero')
<section class="hero">
    <div class="wadah hero-isi">
        <div>
            <div class="arab">بِسْمِ اللّٰهِ الرَّحْمٰنِ الرَّحِيْمِ</div>
            <h1>Tumbuh berakhlak, dekat dengan Al-Qur'an</h1>
            <p class="lead">{{ config('tpaq.nama') }} membina santri dari SD kelas 1 sampai dewasa di {{ config('tpaq.lokasi') }}. Belajar setiap Senin sampai Jumat, ba'da Maghrib hingga Isya.</p>
            <div class="aksi">
                <a class="tombol emas besar" href="{{ route('daftar') }}">Daftar sekarang <x-ikon n="panah" u="18" /></a>
                <a class="tombol transparan besar" href="#program">Lihat program</a>
            </div>
        </div>
        <img class="hero-logo" src="/logo-256.png" alt="Logo TPAQ Al-Hijrah" width="240" height="240" loading="lazy">
    </div>
</section>
@endsection

@section('isi')
<div class="info-cepat">
    <div class="info-item"><span class="lingkar"><x-ikon n="jam" /></span><div><strong>Ba'da Maghrib hingga Isya</strong><span>Senin sampai Jumat, datang 16.50 WITA</span></div></div>
    <div class="info-item"><span class="lingkar"><x-ikon n="pengguna" /></span><div><strong>SD kelas 1 sampai dewasa</strong><span>Kelompok sesuai usia</span></div></div>
    <div class="info-item"><span class="lingkar"><x-ikon n="dompet" /></span><div><strong>{{ $F::rupiah(config('tpaq.nominal_spp')) }} per bulan</strong><span>Dibayar paling lambat tanggal {{ config('tpaq.batas_bayar_spp') }}</span></div></div>
</div>

@if(trim((string) $halaman->isi) !== '')
<section class="bagian">
    <div class="kartu konten-halaman" style="border-left:4px solid var(--emas)">{!! $halaman->isiHtml() !!}</div>
</section>
@endif

<section class="bagian" id="program">
    <div class="bagian-kepala">
        <div class="label-atas">Program</div>
        <h2>Tiga pilar pembinaan</h2>
    </div>
    <div class="grid grid-3">
        @foreach(config('tpaq.program') as $program)
            <div class="kartu-program">
                <span class="lingkar"><x-ikon :n="$ikonProgram[$program] ?? 'buku'" u="22" /></span>
                <h3>{{ $program }}</h3>
                <p>{{ $ketProgram[$program] ?? '' }}</p>
            </div>
        @endforeach
    </div>
</section>

<section class="bagian">
    <div class="bagian-kepala">
        <div class="label-atas">Jadwal</div>
        <h2>Waktu belajar</h2>
    </div>
    <div class="jadwal">
        <div>
            <strong style="font-size:1.1rem;color:var(--hijau-gelap)">Ba'da Maghrib hingga Isya</strong>
            <p class="abu" style="margin:4px 0 12px">{{ config('tpaq.jadwal_rinci') }} Santri shalat Maghrib berjamaah bersama.</p>
            <div class="hari">
                @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $h)<span>{{ $h }}</span>@endforeach
                <span class="libur">Sabtu</span><span class="libur">Ahad</span>
            </div>
        </div>
        <span class="lingkar" style="width:64px;height:64px;border-radius:16px;background:var(--emas-muda);color:#8a6a00"><x-ikon n="masjid" u="32" /></span>
    </div>
    <p class="kecil abu" style="margin-top:10px"><x-ikon n="lokasi" u="16" /> {{ config('tpaq.lokasi') }} · <a href="{{ route('tata-tertib') }}">Baca tata tertib santri</a></p>
</section>

<section class="bagian">
    <div class="bagian-kepala" style="display:flex;justify-content:space-between;align-items:flex-end;gap:10px">
        <div><div class="label-atas">Kabar</div><h2>Pengumuman terbaru</h2></div>
        @if($pengumuman->count())<a href="{{ route('pengumuman') }}" class="kecil" style="font-weight:650;white-space:nowrap">Semua <x-ikon n="panah" u="14" /></a>@endif
    </div>
    @forelse($pengumuman as $p)
        <a class="kartu-berita" href="{{ route('pengumuman.detail', $p) }}">
            <div class="tgl-kotak"><b>{{ $p->terbit_pada->day }}</b><small>{{ substr($F::BULAN[$p->terbit_pada->month], 0, 3) }}</small></div>
            <div>
                <h3>{{ $p->judul }}</h3>
                <p>{{ \Illuminate\Support\Str::limit(strip_tags($p->isi), 110) }}</p>
            </div>
        </a>
    @empty
        <div class="kartu kosong"><span class="lingkar"><x-ikon n="toa" /></span>Belum ada pengumuman.</div>
    @endforelse
</section>

<section class="ajakan">
    <div>
        <h2>Ingin putra-putri Anda bergabung?</h2>
        <p>Lihat syarat dan cara mendaftar, atau hubungi pengurus kami.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="tombol emas" href="{{ route('daftar') }}">Daftar online</a>
        <a class="tombol transparan" href="{{ route('pendaftaran') }}">Syarat pendaftaran</a>
        <a class="tombol transparan" href="{{ route('kontak') }}">Hubungi kami</a>
    </div>
</section>
@endsection
