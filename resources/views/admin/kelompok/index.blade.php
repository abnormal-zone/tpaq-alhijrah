@extends('layouts.app', ['judul' => 'Kelompok'])

@section('isi')
<div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
    <h1 style="margin:0">Kelompok</h1>
    <a class="tombol" href="{{ route('admin.kelompok.create') }}">Tambah kelompok</a>
</div>
<div class="kartu" style="padding:0;margin-top:12px">
<table>
    <thead><tr><th>Nama</th><th>Pengampu</th><th>Santri</th><th></th></tr></thead>
    <tbody>
    @forelse($kelompok as $k)
        <tr>
            <td><strong>{{ $k->nama }}</strong> @if($k->status !== 'aktif')<span class="lencana">Nonaktif</span>@endif
                <div class="kecil abu">{{ $k->program }}</div></td>
            <td>{{ $k->ustadz?->nama ?? '-' }}</td>
            <td><a href="{{ route('admin.santri.index', ['kelompok' => $k->id]) }}">{{ $k->jumlah }}</a></td>
            <td class="kanan"><a href="{{ route('admin.kelompok.edit', $k) }}">Ubah</a> · <a href="{{ route('absensi.rekap.kelompok', $k) }}">Rekap</a></td>
        </tr>
    @empty
        <tr><td colspan="4" class="abu">Belum ada kelompok.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
