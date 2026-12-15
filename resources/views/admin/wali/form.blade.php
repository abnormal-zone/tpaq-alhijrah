@extends('layouts.app', ['judul' => $w->exists ? 'Ubah akun wali' : 'Tambah akun wali'])

@section('isi')
<h1>{{ $w->exists ? 'Ubah akun '.$w->nama : 'Tambah akun wali' }}</h1>
<form method="post" action="{{ $w->exists ? route('admin.wali.update', $w) : route('admin.wali.store') }}" class="kartu" style="max-width:620px">
    @csrf
    @if($w->exists) @method('PUT') @endif
    <div class="medan"><label for="nama">Nama wali</label><input type="text" id="nama" name="nama" value="{{ old('nama', $w->nama) }}" required maxlength="100"></div>
    <div class="medan"><label for="no_hp">No. HP / WhatsApp</label><input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp', $w->exists ? $w->no_tampil : '') }}" required inputmode="tel" placeholder="08xxxxxxxxxx">
        <div class="bantuan">Dipakai untuk masuk portal. {{ $w->exists ? '' : 'Password dibuat otomatis setelah disimpan.' }}</div></div>

    <label>Anak</label>
    <input type="search" id="saring-anak" placeholder="Saring nama santri..." style="margin:6px 0 8px" aria-label="Saring nama santri">
    <div class="pilih-anak" id="pilih-anak">
        @foreach($semuaSantri as $s)
            @php($lain = $s->wali->reject(fn ($x) => $x->id === $w->id))
            <label class="centang" data-nama="{{ mb_strtolower($s->nama) }}">
                <input type="checkbox" name="santri[]" value="{{ $s->id }}" @checked(in_array($s->id, old('santri', $dipilih)))>
                <span>{{ $s->nama }}
                    @if($lain->count())<span class="kecil abu">(akun lain: {{ $lain->pluck('nama')->implode(', ') }})</span>@endif
                </span>
            </label>
        @endforeach
    </div>
    <div class="bantuan">Satu santri boleh terkait dengan lebih dari satu akun, misalnya ayah dan ibu dengan nomor berbeda.</div>

    @if($w->exists)
        <hr style="border:0;border-top:1px solid var(--garis);margin:12px 0">
        <label class="centang"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $w->aktif))> Akun aktif (bisa masuk portal)</label>
    @endif
    <button class="tombol">Simpan</button>
    <a href="{{ route('admin.wali.index') }}" style="margin-left:10px">Batal</a>
</form>
<script>
document.getElementById('saring-anak').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase();
    document.querySelectorAll('#pilih-anak [data-nama]').forEach(function (el) {
        el.hidden = q && el.dataset.nama.indexOf(q) === -1 && !el.querySelector('input').checked;
    });
});
</script>
@endsection
