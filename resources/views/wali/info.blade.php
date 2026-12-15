@extends('layouts.wali', ['judul' => 'Informasi'])
@php($F = \App\Support\Format::class)

@section('isi')
<nav class="tab-kategori tab-info" aria-label="Informasi">
    <a href="{{ route('wali.info') }}" class="{{ $tab === 'umum' ? 'aktif' : '' }}">Informasi Umum @if($belumUmum)<span class="angka-merah">{{ $belumUmum }}</span>@endif</a>
    <a href="{{ route('wali.info', ['tab' => 'keuangan']) }}" class="{{ $tab === 'keuangan' ? 'aktif' : '' }}">Notifikasi Keuangan @if($belumKeuangan)<span class="angka-merah">{{ $belumKeuangan }}</span>@endif</a>
</nav>

@if($tab === 'umum')
    <div class="kartu" style="padding:0">
        @forelse($daftar as $p)
            <a class="baris-daftar {{ $p->terbit_pada > $batasBaru ? 'baru' : '' }}" href="{{ route('wali.info.detail', $p) }}">
                <span class="lingkar"><x-ikon n="toa" u="18" /></span>
                <div class="isi"><strong>{{ $p->judul }}</strong>
                    <span>{{ $F::tanggal($p->terbit_pada) }}@if($p->sasaran === 'wali') · Khusus wali santri @endif</span>
                    <span class="cuplikan">{{ \Illuminate\Support\Str::limit(strip_tags(\Illuminate\Support\Str::markdown($p->isi)), 110) }}</span></div>
                <x-ikon n="panah" u="16" c="panah" />
            </a>
        @empty
            <div class="kosong">Belum ada pengumuman.</div>
        @endforelse
    </div>
    {{ $daftar->links('partials.paginasi') }}
@else
    <h2 class="judul-bagian">Pengingat</h2>
    @forelse($tunggakan as $daftar)
        <a class="notif peringatan" href="{{ route('wali.tagihan') }}">
            <x-ikon n="peringatan" u="20" />
            <div><strong>SPP {{ $daftar->first()->santri->nama }} belum lunas</strong>
                <span>{{ $daftar->map(fn ($t) => $F::bulan($t->bulan))->implode(', ') }} ({{ $F::rupiah($daftar->sum('nominal')) }}). Batas bayar tanggal {{ config('tpaq.batas_bayar_spp') }} setiap bulan.</span></div>
        </a>
    @empty
        <div class="notif"><x-ikon n="centang" u="20" /><div><strong>Tidak ada tunggakan</strong><span>Semua SPP ananda sudah lunas.</span></div></div>
    @endforelse

    <h2 class="judul-bagian">Notifikasi pribadi</h2>
    @forelse($pembayaran as $p)
        <div class="notif {{ $p->created_at > $batasBaru ? 'baru' : '' }}">
            <x-ikon n="struk" u="20" />
            <div><strong>Pembayaran diterima <time>{{ $F::tanggal($p->tanggal) }}</time></strong>
                <span>Terima kasih, pembayaran SPP {{ $p->santri->nama }} sebesar {{ $F::rupiah($p->jumlah) }} untuk {{ $p->tagihan->map(fn ($t) => $F::bulan($t->bulan))->implode(', ') }} sudah diterima.</span></div>
        </div>
    @empty
        <div class="kartu kosong">Belum ada notifikasi pembayaran.</div>
    @endforelse
@endif
@endsection
