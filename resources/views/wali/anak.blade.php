@extends('layouts.wali', ['judul' => $santri->nama])
@php($F = \App\Support\Format::class)
@php($kel = $santri->keanggotaanAktif?->kelompok)

@section('isi')
<a class="kembali" href="{{ route('wali.beranda') }}"><x-ikon n="panah" u="16" /> Beranda</a>
<div class="anak-kepala" style="margin-bottom:14px">
    @if($santri->foto)
        <img class="foto-anak" src="{{ route('wali.foto', $santri) }}" alt="" width="52" height="52">
    @else
        <span class="avatar besar">{{ $F::inisial($santri->nama) }}</span>
    @endif
    <div class="isi">
        <h1 style="margin:0;font-size:1.3rem">{{ $santri->nama }}</h1>
        <span>{{ $kel ? $kel->nama : 'Belum masuk kelompok' }}@if($kel?->ustadz) · {{ $kel->ustadz->nama }}@endif</span>
    </div>
</div>

<nav class="tab-kategori" aria-label="Data ananda">
    @foreach(['absensi' => 'Absensi', 'perkembangan' => 'Perkembangan', 'spp' => 'SPP', 'profil' => 'Profil'] as $kunci => $label)
        <a href="{{ route('wali.anak', [$santri, 'tab' => $kunci]) }}" class="{{ $tab === $kunci ? 'aktif' : '' }}" @if($tab === $kunci) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

@if($tab === 'absensi')
    <div class="bulan-geser">
        <a class="tombol kecil sekunder" href="{{ route('wali.anak', [$santri, 'tab' => 'absensi', 'bulan' => $sebelum]) }}" aria-label="Bulan sebelumnya">&lsaquo;</a>
        <strong>{{ $F::bulan($bulan) }}</strong>
        @if($sesudah)
            <a class="tombol kecil sekunder" href="{{ route('wali.anak', [$santri, 'tab' => 'absensi', 'bulan' => $sesudah]) }}" aria-label="Bulan berikutnya">&rsaquo;</a>
        @else
            <span class="tombol kecil sekunder" aria-hidden="true" style="visibility:hidden">&rsaquo;</span>
        @endif
    </div>
    <div class="ringkas-absen">
        @foreach(\App\Models\Absensi::STATUS as $k => $l)
            <div class="{{ strtolower($k) }}"><b>{{ $hitung[$k] ?? 0 }}</b><small>{{ $l }}</small></div>
        @endforeach
    </div>
    <div class="kartu" style="padding:0">
        @forelse($daftar as $a)
            <div class="baris-daftar">
                <span class="status-absen s-{{ strtolower($a->status) }}">{{ $a->status }}</span>
                <div class="isi"><strong>{{ $F::tanggal($a->sesi->tanggal, true) }}</strong>
                    <span>{{ \App\Models\Absensi::STATUS[$a->status] }}@if($a->catatan) · {{ $a->catatan }}@endif</span></div>
            </div>
        @empty
            <div class="kosong">Belum ada absensi di bulan ini.</div>
        @endforelse
    </div>
    <p class="kecil abu">Absensi diisi ustadz setiap malam setelah kegiatan belajar.</p>

@elseif($tab === 'perkembangan')
    @forelse($daftar as $p)
        <div class="kartu catatan-perkembangan">
            <div class="kecil abu">{{ $F::tanggal($p->tanggal, true) }}</div>
            @if($p->bacaan)<div><span class="label-kecil">Bacaan</span> {{ $p->bacaan }}</div>@endif
            @if($p->hafalan)<div><span class="label-kecil">Hafalan</span> {{ $p->hafalan }}</div>@endif
            @if($p->catatan)<div><span class="label-kecil">Catatan</span> {{ $p->catatan }}</div>@endif
        </div>
    @empty
        <div class="kartu kosong">Belum ada catatan perkembangan dari ustadz.</div>
    @endforelse
    {{ $daftar->links('partials.paginasi') }}

@elseif($tab === 'spp')
    @if($belum->count())
        <div class="pesan galat"><x-ikon n="peringatan" />
            <div><strong>{{ $belum->count() }} bulan belum lunas ({{ $F::rupiah($belum->sum('nominal')) }})</strong><br>
                {{ $belum->sortBy('bulan')->map(fn ($t) => $F::bulan($t->bulan))->implode(', ') }}.
                Pembayaran ke bendahara TPAQ, paling lambat tanggal {{ config('tpaq.batas_bayar_spp') }} setiap bulan.</div>
        </div>
    @else
        <div class="pesan ok"><x-ikon n="centang" /> <div>Semua SPP sudah lunas. Jazakumullahu khairan.</div></div>
    @endif
    <div class="kartu" style="padding:0">
        @forelse($tagihan as $t)
            @php($bayar = $t->pembayaran->first())
            <div class="baris-daftar">
                <div class="isi"><strong>{{ $F::bulan($t->bulan) }}</strong>
                    <span>{{ $F::rupiah($t->nominal) }}@if($t->status === 'lunas' && $bayar) · dibayar {{ $F::tanggal($bayar->tanggal) }}@endif</span></div>
                @if($t->status === 'lunas')
                    <span class="lencana hijau">Lunas</span>
                @else
                    <span class="lencana merah">Belum</span>
                @endif
            </div>
        @empty
            <div class="kosong">Belum ada tagihan SPP.</div>
        @endforelse
    </div>

@else
    <div class="kartu">
        <dl class="data-anak">
            <dt>Nama</dt><dd>{{ $santri->nama }}</dd>
            <dt>Jenis kelamin</dt><dd>{{ $santri->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
            <dt>Tempat, tanggal lahir</dt><dd>{{ collect([$santri->tempat_lahir, $santri->tanggal_lahir ? $F::tanggal($santri->tanggal_lahir) : null])->filter()->implode(', ') ?: '-' }}</dd>
            <dt>Kelompok</dt><dd>{{ $kel?->nama ?? '-' }}</dd>
            <dt>Program</dt><dd>{{ $kel?->program ?? '-' }}</dd>
            <dt>Pengajar</dt><dd>{{ $kel?->ustadz?->nama ?? '-' }}</dd>
            <dt>Tanggal masuk</dt><dd>{{ $F::tanggal($santri->tanggal_masuk) }}</dd>
            <dt>Status</dt><dd>{{ \App\Models\Santri::STATUS[$santri->status] ?? $santri->status }}</dd>
        </dl>
    </div>
    @if($tautanPerbaikan)
        <a class="tombol biru penuh" href="{{ $tautanPerbaikan }}" target="_blank" rel="noopener"><x-ikon n="whatsapp" u="18" /> Ajukan perbaikan data</a>
    @else
        <p class="kecil abu">Ada data yang keliru? Sampaikan ke admin TPAQ agar diperbaiki.</p>
    @endif
@endif
@endsection
