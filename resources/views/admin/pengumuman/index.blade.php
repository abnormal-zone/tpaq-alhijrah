@extends('layouts.app', ['judul' => 'Pengumuman'])

@section('isi')
<div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
    <h1 style="margin:0">Pengumuman</h1>
    <a class="tombol" href="{{ route('admin.pengumuman.create') }}">Tulis pengumuman</a>
</div>
<div class="kartu" style="padding:0;margin-top:12px">
<table>
    <thead><tr><th>Judul</th><th>Sasaran</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $p)
        <tr>
            <td>{{ $p->judul }}<div class="kecil abu">{{ $p->terbit_pada ? \App\Support\Format::tanggal($p->terbit_pada) : 'Belum terbit' }}</div></td>
            <td><span class="lencana {{ $p->sasaran === 'publik' ? 'hijau' : 'kuning' }}">{{ ucfirst($p->sasaran) }}</span></td>
            <td>{{ $p->status === 'terbit' ? ($p->terbit_pada?->isFuture() ? 'Terjadwal' : 'Terbit') : 'Draf' }}</td>
            <td class="kanan"><a href="{{ route('admin.pengumuman.edit', $p) }}">Ubah</a></td>
        </tr>
    @empty
        <tr><td colspan="4" class="abu">Belum ada pengumuman.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $daftar->links('partials.paginasi') }}
@endsection
