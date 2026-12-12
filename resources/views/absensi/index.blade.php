@extends('layouts.app', ['judul' => 'Absensi'])

@section('isi')
<h1>Absensi</h1>
<p class="abu">{{ \App\Support\Format::tanggal(today(), true) }}</p>
@forelse($kelompok as $k)
    <div class="kartu" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
        <div>
            <strong>{{ $k->nama }}</strong>
            <div class="kecil abu">{{ $k->program }} · {{ $k->ustadz?->nama ?? 'Belum ada pengampu' }}</div>
            @if(in_array($k->id, $sudah))<span class="lencana hijau">Sudah diisi</span>@else<span class="lencana kuning">Belum diisi</span>@endif
        </div>
        <div style="display:flex;gap:6px">
            <a class="tombol kecil sekunder" href="{{ route('absensi.rekap.kelompok', $k) }}">Rekap</a>
            <a class="tombol kecil" href="{{ route('absensi.form', $k) }}">Isi absensi</a>
        </div>
    </div>
@empty
    <p class="abu">Tidak ada kelompok untuk Anda.</p>
@endforelse
@endsection
