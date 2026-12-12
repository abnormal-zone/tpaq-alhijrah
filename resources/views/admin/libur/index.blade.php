@extends('layouts.app', ['judul' => 'Bulan libur'])

@section('isi')
<h1>Bulan libur</h1>
<p class="abu">Bulan yang libur penuh tidak ditagih SPP. Bulan yang hanya libur sebagian, misalnya dua minggu, tetap ditagih penuh. Jangan ditandai di sini.</p>
<form method="post" action="{{ route('admin.libur.store') }}" class="kartu">
    @csrf
    <div class="baris-form">
        <div><label for="bulan">Bulan</label><input type="month" id="bulan" name="bulan" value="{{ old('bulan') }}" required></div>
        <div><label for="keterangan">Keterangan</label><input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" maxlength="150" placeholder="Contoh: libur Idul Fitri"></div>
        <button class="tombol" onclick="return confirm('Tandai bulan ini libur? Tagihan bulan itu yang belum lunas akan dibatalkan.')">Tandai libur</button>
    </div>
</form>
<div class="kartu" style="padding:0">
<table>
    <thead><tr><th>Bulan</th><th>Keterangan</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $l)
        <tr>
            <td>{{ \App\Support\Format::bulan($l->bulan) }}</td>
            <td>{{ $l->keterangan }}</td>
            <td class="kanan">
                <form method="post" action="{{ route('admin.libur.destroy', $l) }}" onsubmit="return confirm('Hapus tanda libur?')">@csrf @method('DELETE')<button class="tombol sekunder kecil">Hapus</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="3" class="abu">Belum ada bulan libur.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
