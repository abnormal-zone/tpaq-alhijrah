@extends('layouts.app', ['judul' => 'Santri'])

@section('isi')
<div class="kepala-halaman">
    <h1 style="margin:0">Santri</h1>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="tombol sekunder" href="{{ route('admin.santri.impor') }}"><x-ikon n="unduh" u="18" /> Impor Excel</a>
        <a class="tombol" href="{{ route('admin.santri.create') }}"><x-ikon n="plus" u="18" /> Tambah santri</a>
    </div>
</div>
<form method="get" class="baris-form" style="margin:12px 0">
    <div><label for="cari">Nama</label><input type="search" id="cari" name="cari" value="{{ $cari }}"></div>
    <div><label for="status">Status</label>
        <select id="status" name="status">
            <option value="semua">Semua</option>
            @foreach(\App\Models\Santri::STATUS as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach
        </select>
    </div>
    <div><label for="kelompok">Kelompok</label>
        <select id="kelompok" name="kelompok">
            <option value="">Semua</option>
            @foreach($daftarKelompok as $k)<option value="{{ $k->id }}" @selected((string) $kelompokId === (string) $k->id)>{{ $k->nama }}</option>@endforeach
        </select>
    </div>
    <button class="tombol sekunder">Saring</button>
</form>
<p class="abu kecil">{{ $santri->total() }} santri</p>
<div class="kartu tabel">
<table>
    <thead><tr><th>Nama</th><th>Kelompok</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($santri as $s)
        <tr>
            <td><a href="{{ route('admin.santri.show', $s) }}">{{ $s->nama }}</a> <span class="abu kecil">{{ $s->jenis_kelamin }}</span></td>
            <td>{{ $s->keanggotaanAktif?->kelompok?->nama ?? '-' }}</td>
            <td><span class="lencana {{ $s->status === 'aktif' ? 'hijau' : '' }}">{{ \App\Models\Santri::STATUS[$s->status] }}</span></td>
        </tr>
    @empty
        <tr><td colspan="3" class="abu">Tidak ada santri.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $santri->links('partials.paginasi') }}
@endsection
