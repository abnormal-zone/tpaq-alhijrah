@extends('layouts.app', ['judul' => 'Impor santri'])
@php($F = \App\Support\Format::class)

@section('isi')
<a class="kembali" href="{{ route('admin.santri.index') }}"><x-ikon n="panah" u="16" /> Semua santri</a>
<div class="kepala-halaman"><div><h1>Impor santri dari Excel</h1><p>Tambah banyak santri sekaligus.</p></div></div>

@if(! $hasil)
<div class="grid grid-2" style="align-items:start">
    <div class="kartu">
        <div class="kartu-judul"><h3>1. Unduh template</h3><span class="lingkar" style="width:38px;height:38px;background:var(--hijau-muda);color:var(--hijau)"><x-ikon n="unduh" u="18" /></span></div>
        <p class="abu kecil">Isi data mulai baris kedua. Kolomnya mengikuti Formulir Pendaftaran. Yang wajib hanya <b>Nama lengkap</b> dan <b>L/P</b>. Petunjuk lengkap ada di lembar "Petunjuk".</p>
        <a class="tombol sekunder" href="{{ route('admin.santri.impor.template') }}"><x-ikon n="unduh" u="18" /> Unduh template Excel</a>
        <details style="margin-top:14px">
            <summary class="kecil">Kolom di template</summary>
            <ol class="kecil abu" style="margin:8px 0 0;padding-left:1.2rem">
                @foreach(\App\Http\Controllers\Admin\ImporSantriController::KOLOM as $k)<li>{{ $k }}</li>@endforeach
            </ol>
        </details>
    </div>
    <form class="kartu" method="post" action="{{ route('admin.santri.impor.pratinjau') }}" enctype="multipart/form-data">
        @csrf
        <div class="kartu-judul"><h3>2. Unggah berkas</h3><span class="lingkar" style="width:38px;height:38px;background:var(--emas-muda);color:#8a5a10"><x-ikon n="dokumen" u="18" /></span></div>
        <div class="medan">
            <label for="berkas">Berkas Excel (.xlsx) atau CSV</label>
            <input type="file" id="berkas" name="berkas" accept=".xlsx,.csv" required>
            <div class="bantuan">Maksimal 2 MB, {{ \App\Http\Controllers\Admin\ImporSantriController::MAKS_BARIS }} baris. Data belum disimpan sebelum Anda menekan Simpan di langkah berikutnya.</div>
        </div>
        <button class="tombol penuh">Periksa berkas</button>
    </form>
</div>
@if($daftarKelompok->count())
    <p class="kecil abu">Nama kelompok yang dikenali: {{ $daftarKelompok->implode(', ') }}.</p>
@endif
@else
@php($ok = collect($hasil)->where('status', 'ok'))
@php($lewati = collect($hasil)->where('status', 'lewati'))
@php($galat = collect($hasil)->where('status', 'galat'))
<div class="grid grid-3" style="grid-template-columns:repeat(3,1fr)">
    <div class="statistik"><div class="angka" style="color:var(--hijau)">{{ $ok->count() }}</div><div class="ket">Siap disimpan</div></div>
    <div class="statistik"><div class="angka" style="color:#8a5a10">{{ $lewati->count() }}</div><div class="ket">Dilewati</div></div>
    <div class="statistik"><div class="angka" style="color:var(--merah)">{{ $galat->count() }}</div><div class="ket">Perlu diperbaiki</div></div>
</div>

@if($galat->count())
    <div class="pesan galat" style="margin-top:14px"><x-ikon n="peringatan" /> <div>Baris yang perlu diperbaiki tidak akan disimpan. Perbaiki di Excel lalu unggah lagi, atau simpan dulu yang sudah benar.</div></div>
@endif

<div class="kartu tabel tabel-gulir" style="margin-top:14px">
<table>
    <thead><tr><th>Baris</th><th>Nama</th><th>L/P</th><th>Lahir</th><th>Kelompok</th><th>Orang tua</th><th>Keterangan</th></tr></thead>
    <tbody>
    @foreach($hasil as $b)
        <tr>
            <td class="abu">{{ $b['baris'] }}</td>
            <td><strong>{{ $b['data']['nama'] ?? '-' }}</strong></td>
            <td>{{ $b['data']['jenis_kelamin'] ?: '-' }}</td>
            <td class="kecil">{{ $b['data']['tanggal_lahir'] ? $F::tanggal($b['data']['tanggal_lahir']) : '-' }}</td>
            <td class="kecil">{{ $b['kelompok'] ?? '-' }}</td>
            <td class="kecil">{{ collect([$b['data']['nama_ayah'], $b['data']['nama_ibu'], $b['data']['nama_wali']])->filter()->implode(' / ') ?: '-' }}@if($b['data']['wa_wali'])<div class="abu">{{ $b['data']['wa_wali'] }}</div>@endif</td>
            <td>
                @if($b['status'] === 'ok')<span class="lencana hijau">Siap</span>
                @elseif($b['status'] === 'lewati')<span class="lencana kuning">{{ implode('; ', $b['catatan']) }}</span>
                @else<span class="lencana merah" style="white-space:normal">{{ implode('; ', $b['catatan']) }}</span>@endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>

<div class="simpan-tetap" style="display:flex;gap:10px;flex-wrap:wrap">
    <a class="tombol sekunder" href="{{ route('admin.santri.impor') }}">Unggah ulang</a>
    @if($ok->count())
        <form method="post" action="{{ route('admin.santri.impor.simpan') }}" style="flex:1">
            @csrf
            <button class="tombol penuh" onclick="this.disabled=true;this.form.submit()"><x-ikon n="centang" /> Simpan {{ $ok->count() }} santri</button>
        </form>
    @endif
</div>
@endif
@endsection
