@extends('layouts.publik', ['judul' => 'Formulir pendaftaran'])

@section('hero')
<section class="judul-halaman"><div class="wadah"><h1>Formulir Pendaftaran Santri</h1><p>Diisi oleh orang tua/wali. Sekitar 5 menit.</p></div></section>
@endsection

@section('isi')
<div class="sempit" style="margin:0 auto">
    @if(session('galat'))<div class="pesan galat"><x-ikon n="peringatan" /> <div>{{ session('galat') }}</div></div>@endif
    @if($errors->any())
        <div class="pesan galat" role="alert"><x-ikon n="peringatan" />
            <div><strong>Mohon periksa lagi:</strong>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        </div>
    @endif
    <div class="pesan info"><x-ikon n="dokumen" /> <div>Kolom bertanda * wajib diisi. Fotokopi akte kelahiran dan kartu keluarga diserahkan langsung ke pengurus setelah pendaftaran diterima.</div></div>

    <form method="post" action="{{ route('daftar.kirim') }}" enctype="multipart/form-data">
        @csrf
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Situs web <input type="text" name="situs_web" tabindex="-1" autocomplete="off"></label></div>

        @include('partials.data-diri', ['m' => $m, 'waWajib' => true])

        <section class="kartu">
            <div class="kartu-judul"><h3>Persetujuan orang tua/wali</h3><span class="lingkar" style="width:38px;height:38px;background:var(--hijau-muda);color:var(--hijau)"><x-ikon n="centang-kotak" u="18" /></span></div>
            <p class="kecil">Saya memberikan izin kepada anak saya untuk mengikuti kegiatan pembelajaran di Taman Pendidikan Akhlak dan Al-Qur'an Masjid Al-Hijrah Baruga Kendari, bersedia mengikuti jadwal yang sudah diatur, dan menyatakan data di atas benar serta dapat dipertanggungjawabkan.</p>
            <label class="centang" style="margin-bottom:0"><input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required> Saya setuju dan sudah membaca&nbsp;<a href="{{ route('tata-tertib') }}" target="_blank">tata tertib santri</a></label>
        </section>

        <div class="simpan-tetap" style="bottom:0"><button class="tombol penuh besar" onclick="var f=this.form;if(f.checkValidity()){this.disabled=true;this.textContent='Mengirim...';f.submit();}"><x-ikon n="centang" /> Kirim pendaftaran</button></div>
    </form>
</div>
@endsection
