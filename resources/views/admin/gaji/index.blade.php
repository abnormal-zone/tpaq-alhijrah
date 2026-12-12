@extends('layouts.app', ['judul' => 'Rekap gaji'])
@php($F = \App\Support\Format::class)

@section('isi')
@include('partials.tab-keuangan')
<div class="kepala-halaman">
    <div><h1>Rekap gaji</h1><p>{{ $F::bulan($bulan) }} · honor per kehadiran</p></div>
    <form method="get" style="min-width:170px"><label for="bln" class="kecil">Ganti bulan</label>
        <input type="month" id="bln" name="bulan" value="{{ $bulan }}" max="{{ today()->format('Y-m') }}" onchange="this.form.submit()"></form>
</div>
@if($errors->any())<div class="pesan galat"><x-ikon n="peringatan" /> <div>{{ $errors->first() }}</div></div>@endif

<div class="grid grid-3" style="grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:12px">
    <div class="statistik"><div class="kecil abu">Total gaji</div><div class="angka" style="font-size:1.15rem">{{ $F::rupiah($baris->sum('total')) }}</div></div>
    <div class="statistik"><div class="kecil abu">Kehadiran</div><div class="angka" style="font-size:1.15rem">{{ $baris->sum('jumlah_hadir') }}</div></div>
    <div class="statistik"><div class="kecil abu">Dibayar</div><div class="angka" style="font-size:1.15rem">{{ $baris->filter(fn ($g) => $g->dibayar_pada)->count() }}/{{ $baris->count() }}</div></div>
</div>

@if($terkunci)
    <div class="pesan ok"><x-ikon n="kunci" /> <div>Rekap dikunci. Angka tidak berubah lagi walau data kehadiran dikoreksi.</div></div>
@else
    <div class="pesan info"><x-ikon n="jam" /> <div>Angka sementara, mengikuti data kehadiran terbaru. Kunci setelah bulan selesai dan sudah dicek, lalu tandai dibayar.</div></div>
@endif

@if($baris->isEmpty())
    <div class="kartu kosong">Belum ada akun ustadz aktif.</div>
@else
<form method="post" action="{{ route('admin.gaji.simpan', $bulan) }}" id="f-gaji">
    @csrf
    @foreach($baris as $g)
        <div class="kartu gaji-kartu {{ $g->dibayar_pada ? 'lunas' : '' }}">
            <div class="gaji-atas">
                <span class="avatar">{{ $F::inisial($g->user->nama) }}</span>
                <div style="min-width:0;flex:1"><strong>{{ $g->user->nama }}</strong>
                    <div class="kecil abu">{{ $g->jumlah_hadir }} hadir × {{ $F::rupiah($g->honor_per_hadir) }} = {{ $F::rupiah($g->honor) }}</div></div>
                <div style="text-align:right"><div class="gaji-total">{{ $F::rupiah($g->total) }}</div>
                    @if($g->dibayar_pada)<span class="lencana hijau">Dibayar {{ $g->dibayar_pada->format('d/m') }}</span>@endif</div>
            </div>
            @if(! $terkunci)
                <div class="gaji-isian">
                    <label>Honor per hadir<input type="number" name="g[{{ $g->user_id }}][honor_per_hadir]" min="0" step="1000" value="{{ $g->honor_per_hadir }}" required></label>
                    <label>Tambahan<input type="number" name="g[{{ $g->user_id }}][tambahan]" min="0" step="1000" value="{{ $g->tambahan ?: '' }}" placeholder="0"></label>
                    <label>Potongan<input type="number" name="g[{{ $g->user_id }}][potongan]" min="0" step="1000" value="{{ $g->potongan ?: '' }}" placeholder="0"></label>
                </div>
                <input name="g[{{ $g->user_id }}][catatan]" value="{{ $g->catatan }}" maxlength="255" placeholder="Catatan tambahan/potongan (opsional)" aria-label="Catatan {{ $g->user->nama }}" style="margin-top:8px">
            @else
                @if($g->tambahan || $g->potongan || $g->catatan)
                    <div class="kecil abu" style="margin-top:6px">@if($g->tambahan)Tambahan {{ $F::rupiah($g->tambahan) }} · @endif @if($g->potongan)Potongan {{ $F::rupiah($g->potongan) }} · @endif{{ $g->catatan }}</div>
                @endif
                <div style="display:flex;gap:6px;margin-top:10px">
                    <a class="tombol kecil sekunder" href="{{ route('admin.gaji.slip', [$bulan, $g->user_id]) }}" target="_blank"><x-ikon n="dokumen" u="16" /> Slip</a>
                    <button type="submit" form="bayar-{{ $g->id }}" class="tombol kecil {{ $g->dibayar_pada ? 'sekunder' : '' }}" @if($g->dibayar_pada) onclick="return confirm('Batalkan tanda dibayar?')" @endif>{{ $g->dibayar_pada ? 'Batal dibayar' : 'Tandai dibayar' }}</button>
                </div>
            @endif
        </div>
    @endforeach
    @if(! $terkunci)
        <div class="bantuan" style="margin-bottom:10px">Honor per hadir yang diubah di sini juga menjadi honor bulan-bulan berikutnya untuk ustadz tersebut.</div>
        <div class="simpan-tetap"><button class="tombol penuh besar"><x-ikon n="centang" /> Simpan rekap</button></div>
    @endif
</form>
@if($terkunci)
    @foreach($baris as $g)<form method="post" action="{{ route('admin.gaji.bayar', $g) }}" id="bayar-{{ $g->id }}">@csrf</form>@endforeach
@endif
@endif

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px">
    <a class="tombol sekunder" href="{{ route('admin.gaji.excel', $bulan) }}"><x-ikon n="unduh" u="18" /> Unduh Excel</a>
    @if(! $terkunci && $baris->isNotEmpty())
        <form method="post" action="{{ route('admin.gaji.kunci', $bulan) }}" onsubmit="return confirm('Kunci rekap {{ $F::bulan($bulan) }}? Simpan perubahan dulu jika ada. Angka akan dibekukan.')">@csrf<button class="tombol emas"><x-ikon n="kunci" u="18" /> Kunci rekap</button></form>
    @elseif($terkunci && ! $adaDibayar)
        <form method="post" action="{{ route('admin.gaji.buka', $bulan) }}" onsubmit="return confirm('Buka kunci rekap ini?')">@csrf<button class="tombol sekunder">Buka kunci</button></form>
    @endif
</div>
@endsection
