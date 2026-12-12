@extends('layouts.app', ['judul' => $santri->nama])
@php($F = \App\Support\Format::class)

@section('isi')
<a class="kembali" href="{{ route('admin.santri.index') }}"><x-ikon n="panah" u="16" /> Semua santri</a>
<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;flex-wrap:wrap">
    <div>
        <h1 style="margin-bottom:4px">{{ $santri->nama }}</h1>
        <span class="lencana {{ $santri->status === 'aktif' ? 'hijau' : '' }}">{{ \App\Models\Santri::STATUS[$santri->status] }}</span>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
        <a class="tombol sekunder kecil" href="{{ route('admin.santri.edit', $santri) }}">Ubah data</a>
        <a class="tombol sekunder kecil" href="{{ route('spp.santri', $santri) }}">SPP</a>
        <a class="tombol sekunder kecil" href="{{ route('absensi.rekap.santri', $santri) }}">Absensi</a>
    </div>
</div>

<div class="kartu" style="margin-top:12px">
<table>
    <tr><th>Jenis kelamin</th><td>{{ $santri->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
    <tr><th>Tanggal lahir</th><td>{{ $F::tanggal($santri->tanggal_lahir) }}</td></tr>
    <tr><th>Alamat</th><td>{{ $santri->alamat ?: '-' }}</td></tr>
    <tr><th>Wali</th><td>{{ $santri->nama_wali ?: '-' }} @if($santri->wa_wali)· <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $santri->wa_wali)) }}" rel="noopener" target="_blank">{{ $santri->wa_wali }}</a>@endif</td></tr>
    <tr><th>Tanggal masuk</th><td>{{ $F::tanggal($santri->tanggal_masuk) }}</td></tr>
</table>
</div>

<h2>Kelompok</h2>
@if(in_array($santri->status, ['aktif', 'cuti']))
<form method="post" action="{{ route('admin.santri.pindah', $santri) }}" class="kartu">
    @csrf
    <strong>{{ $santri->keanggotaanAktif ? 'Pindahkan ke kelompok lain' : 'Masukkan ke kelompok' }}</strong>
    <div class="baris-form" style="margin-top:8px">
        <div><label for="kelompok_id">Kelompok</label>
            <select id="kelompok_id" name="kelompok_id" required>
                @foreach($daftarKelompok as $k)
                    @continue($santri->keanggotaanAktif && $santri->keanggotaanAktif->kelompok_id === $k->id)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="mulai">Mulai tanggal</label><input type="date" id="mulai" name="mulai" value="{{ today()->toDateString() }}" required></div>
        <button class="tombol">Simpan</button>
    </div>
    <div class="bantuan">Keanggotaan lama ditutup sehari sebelum tanggal mulai. Riwayat tetap tersimpan.</div>
</form>
@endif

<div class="kartu tabel">
<table>
    <thead><tr><th>Kelompok</th><th>Mulai</th><th>Selesai</th></tr></thead>
    <tbody>
    @forelse($santri->keanggotaan as $k)
        <tr>
            <td>{{ $k->kelompok->nama }}</td>
            <td>{{ $F::tanggal($k->mulai) }}</td>
            <td>{!! $k->selesai ? e($F::tanggal($k->selesai)) : '<span class="lencana hijau">Sekarang</span>' !!}</td>
        </tr>
    @empty
        <tr><td colspan="3" class="abu">Belum masuk kelompok.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<p class="kecil"><a href="{{ route('admin.audit.index', ['model' => 'Santri', 'id' => $santri->id]) }}">Lihat riwayat perubahan data</a></p>
@endsection
