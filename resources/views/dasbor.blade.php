@extends('layouts.app', ['judul' => 'Dasbor'])
@php($F = \App\Support\Format::class)

@section('isi')
<h1>Assalamu'alaikum, {{ $user->nama }}</h1>
<p class="abu">{{ $F::tanggal(today(), true) }} · {{ implode(', ', $user->daftarPeran()) }}</p>

@isset($kelompokSaya)
    <h2>Absensi malam ini</h2>
    @forelse($kelompokSaya as $k)
        <div class="kartu" style="display:flex;justify-content:space-between;align-items:center;gap:10px">
            <div>
                <strong>{{ $k->nama }}</strong><br>
                @if($k->sudahAbsen)<span class="lencana hijau">Sudah diisi</span>@else<span class="lencana kuning">Belum diisi</span>@endif
            </div>
            <a class="tombol" href="{{ route('absensi.form', $k) }}">{{ $k->sudahAbsen ? 'Lihat' : 'Isi absensi' }}</a>
        </div>
    @empty
        <p class="abu">Anda belum ditunjuk sebagai pengampu kelompok. Hubungi admin.</p>
    @endforelse
@endisset

@isset($belumAbsen)
    <h2>Ringkasan</h2>
    <div class="grid grid-3">
        <div class="kartu"><div class="angka">{{ $jumlahSantri }}</div>santri aktif</div>
        <div class="kartu"><div class="angka">{{ $jumlahKelompok }}</div>kelompok aktif</div>
        <div class="kartu"><div class="angka">{{ $belumAbsen->count() }}</div>kelompok belum absen hari ini</div>
    </div>
    <h3>Kelompok yang belum mengisi absensi hari ini</h3>
    @if(! $hariKegiatan)<p class="pesan info">Hari ini bukan hari kegiatan (Senin sampai Jumat).</p>@endif
    @if($belumAbsen->isEmpty())
        <p class="pesan ok">Semua kelompok sudah mengisi absensi.</p>
    @else
        <div class="kartu">
            @foreach($belumAbsen as $k)
                <div style="padding:6px 0;border-bottom:1px solid var(--garis)">
                    <strong>{{ $k->nama }}</strong> <span class="abu kecil">{{ $k->ustadz?->nama ?? 'Belum ada pengampu' }}</span>
                    <a class="kecil" style="float:right" href="{{ route('absensi.form', $k) }}">Isi</a>
                </div>
            @endforeach
        </div>
    @endif
@endisset

@isset($tagihanBulanIni)
    <h2>SPP {{ $F::bulan(now()->format('Y-m')) }}</h2>
    <div class="grid grid-3">
        <div class="kartu"><div class="angka">{{ $lunasBulanIni }}/{{ $tagihanBulanIni }}</div>tagihan bulan ini lunas</div>
        <div class="kartu"><div class="angka">{{ $santriMenunggak }}</div>santri punya tunggakan</div>
        <div class="kartu"><a class="tombol penuh" href="{{ route('spp.index') }}">Catat pembayaran</a></div>
    </div>
@endisset

<h2>Info internal</h2>
@forelse($info as $p)
    <div class="kartu">
        <a href="{{ route('info.detail', $p) }}"><strong>{{ $p->judul }}</strong></a>
        <div class="kecil abu">{{ $F::tanggal($p->terbit_pada) }}</div>
    </div>
@empty
    <p class="abu">Belum ada info internal.</p>
@endforelse
@endsection
