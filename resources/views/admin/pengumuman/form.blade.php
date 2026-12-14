@extends('layouts.app', ['judul' => $p->exists ? 'Ubah pengumuman' : 'Tulis pengumuman'])

@section('isi')
<h1>{{ $p->exists ? 'Ubah pengumuman' : 'Tulis pengumuman' }}</h1>
<form method="post" action="{{ $p->exists ? route('admin.pengumuman.update', $p) : route('admin.pengumuman.store') }}" enctype="multipart/form-data" class="kartu">
    @csrf
    @if($p->exists) @method('PUT') @endif
    <div class="medan"><label for="judul">Judul</label><input type="text" id="judul" name="judul" value="{{ old('judul', $p->judul) }}" required maxlength="150"></div>
    <div class="medan"><label for="isi">Isi</label><textarea id="isi" name="isi" required>{{ old('isi', $p->isi) }}</textarea>
        <div class="bantuan">Baris kosong memisahkan paragraf. **teks** untuk tebal. Awali baris dengan "- " untuk daftar.</div></div>
    <div class="grid grid-2">
        <div class="medan"><label for="sasaran">Sasaran</label>
            <select id="sasaran" name="sasaran">
                <option value="publik" @selected(old('sasaran', $p->sasaran) === 'publik')>Publik (tampil di situs)</option>
                <option value="internal" @selected(old('sasaran', $p->sasaran) === 'internal')>Internal (ustadz dan bendahara)</option>
                <option value="wali" @selected(old('sasaran', $p->sasaran) === 'wali')>Khusus wali santri (tampil di portal wali)</option>
            </select>
        </div>
        <div class="medan"><label for="status">Status</label>
            <select id="status" name="status">
                <option value="draf" @selected(old('status', $p->status) === 'draf')>Draf</option>
                <option value="terbit" @selected(old('status', $p->status) === 'terbit')>Terbit</option>
            </select>
        </div>
    </div>
    <div class="medan"><label for="terbit_pada">Tanggal terbit</label>
        <input type="datetime-local" id="terbit_pada" name="terbit_pada" value="{{ old('terbit_pada', $p->terbit_pada?->format('Y-m-d\TH:i')) }}">
        <div class="bantuan">Kosongkan untuk terbit sekarang. Isi tanggal nanti untuk menjadwalkan.</div></div>
    <div class="medan"><label for="gambar">Gambar (opsional)</label><input type="file" id="gambar" name="gambar" accept="image/*">
        @if($p->gambar)
            <p style="margin-top:8px"><img src="{{ route('pengumuman.gambar', $p) }}" alt="" style="max-height:160px"></p>
            <label class="centang"><input type="checkbox" name="hapus_gambar" value="1"> Hapus gambar</label>
        @endif
    </div>
    <button class="tombol">Simpan</button>
    <a href="{{ route('admin.pengumuman.index') }}" style="margin-left:10px">Batal</a>
</form>
@if($p->exists)
<form method="post" action="{{ route('admin.pengumuman.destroy', $p) }}" onsubmit="return confirm('Hapus pengumuman ini?')">
    @csrf @method('DELETE')
    <button class="tombol bahaya kecil">Hapus pengumuman</button>
</form>
@endif
@endsection
