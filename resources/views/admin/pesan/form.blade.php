@extends('layouts.app', ['judul' => 'Buat pesan WhatsApp'])

@section('isi')
<a class="kembali" href="{{ route('admin.pesan.index') }}"><x-ikon n="panah" u="16" /> Pesan WhatsApp</a>
<h1>Buat pesan</h1>
@if($errors->any())<div class="pesan galat"><x-ikon n="peringatan" /> <div>{{ $errors->first() }}</div></div>@endif

<form method="post" action="{{ route('admin.pesan.store') }}" class="grid grid-2" style="align-items:start">
    @csrf
    <div class="kartu">
        <div class="medan"><label>Jenis pesan</label>
            <div class="pilih-jenis">
                @foreach(\App\Models\PesanWa::JENIS as $k => $l)
                    <label><input type="radio" name="jenis" value="{{ $k }}" @checked(old('jenis', $jenis) === $k)> {{ $l }}</label>
                @endforeach
            </div>
        </div>
        <div class="medan" id="m-pengumuman" @if(old('jenis', $jenis) !== 'pengumuman') hidden @endif>
            <label for="dari">Ambil dari pengumuman situs (opsional)</label>
            <select id="dari" onchange="if(this.value) location='{{ route('admin.pesan.create') }}?pengumuman='+this.value">
                <option value="">Pilih pengumuman</option>
                @foreach($daftarPengumuman as $pg)<option value="{{ $pg->id }}">{{ $pg->judul }}</option>@endforeach
            </select>
        </div>
        <div class="medan"><label for="sasaran">Dikirim ke</label>
            <select id="sasaran" name="sasaran" required>
                <option value="semua" @selected(old('sasaran') === 'semua')>Semua santri aktif</option>
                <option value="menunggak" @selected(old('sasaran', $jenis === 'tunggakan' ? 'menunggak' : '') === 'menunggak')>Santri yang menunggak SPP</option>
                @foreach($daftarKelompok as $k)<option value="kelompok:{{ $k->id }}" @selected(old('sasaran') === 'kelompok:'.$k->id)>{{ $k->nama }}</option>@endforeach
            </select>
        </div>
        <div class="medan" id="m-bulan" @if(old('jenis', $jenis) !== 'laporan') hidden @endif>
            <label for="bulan">Bulan laporan</label>
            <input type="month" id="bulan" name="bulan" value="{{ old('bulan', today()->format('Y-m')) }}" max="{{ today()->format('Y-m') }}">
        </div>
        <div class="medan"><label for="judul">Judul (hanya untuk catatan pengurus)</label>
            <input id="judul" name="judul" maxlength="150" required value="{{ old('judul', $judul) }}" placeholder="Contoh: Laporan Januari kelompok A">
        </div>
    </div>

    <div class="kartu">
        <div class="medan" style="margin-bottom:8px"><label for="templat">Isi pesan</label>
            <textarea id="templat" name="templat" rows="14" maxlength="3000" required style="font-family:inherit">{{ old('templat', $templat) }}</textarea>
            <div class="bantuan">Kata dalam kurung kurawal diganti otomatis per santri. Ketuk untuk menyisipkan. *tebal* dan _miring_ tampil di WhatsApp.</div>
        </div>
        <div class="variabel">
            @foreach(\App\Services\PesanWali::VARIABEL as $v => $l)
                <button type="button" class="lencana" data-v="{{ $v }}" title="{{ $l }}">{{ $l }}</button>
            @endforeach
        </div>
        <button class="tombol penuh besar" style="margin-top:14px"><x-ikon n="centang" /> Siapkan pesan</button>
        <div class="bantuan" style="text-align:center">Belum terkirim. Anda akan melihat daftar orang tua dan mengirimnya satu per satu.</div>
    </div>
</form>

<script>
(function () {
    const bawaan = @json($bawaan);
    const ta = document.getElementById('templat');
    let asli = ta.value;
    document.querySelectorAll('input[name=jenis]').forEach(r => r.addEventListener('change', () => {
        document.getElementById('m-bulan').hidden = r.value !== 'laporan';
        document.getElementById('m-pengumuman').hidden = r.value !== 'pengumuman';
        const s = document.getElementById('sasaran');
        if (r.value === 'tunggakan') s.value = 'menunggak'; else if (s.value === 'menunggak') s.value = 'semua';
        // Ganti templat hanya bila belum diubah.
        if (ta.value === asli) { ta.value = asli = bawaan[r.value]; }
    }));
    document.querySelectorAll('.variabel [data-v]').forEach(b => b.addEventListener('click', () => {
        const t = '{' + b.dataset.v + '}', a = ta.selectionStart, z = ta.selectionEnd;
        ta.value = ta.value.slice(0, a) + t + ta.value.slice(z);
        ta.focus(); ta.selectionStart = ta.selectionEnd = a + t.length;
    }));
})();
</script>
@endsection
