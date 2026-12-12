@extends('layouts.publik', ['judul' => 'Pendaftaran terkirim'])

@section('isi')
<div class="sempit" style="margin:0 auto">
    <div class="kartu tengah" style="padding:32px 22px">
        <span class="lingkar" style="width:64px;height:64px;border-radius:50%;background:var(--hijau-muda);color:var(--hijau);margin-bottom:12px"><x-ikon n="centang" u="32" /></span>
        <h1>Jazakumullahu khairan</h1>
        @if(session('nomor'))
            <p>Pendaftaran <strong>{{ session('nama') }}</strong> sudah kami terima dengan nomor <strong>{{ str_pad(session('nomor'), 4, '0', STR_PAD_LEFT) }}</strong>.</p>
        @else
            <p>Pendaftaran sudah kami terima.</p>
        @endif
        <p class="abu">Pengurus akan menghubungi Anda lewat WhatsApp. Saat datang ke TPAQ, mohon bawa fotokopi akte kelahiran dan kartu keluarga.</p>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:16px">
            <a class="tombol sekunder" href="{{ route('tata-tertib') }}">Baca tata tertib</a>
            <a class="tombol" href="{{ route('beranda') }}">Kembali ke Beranda</a>
        </div>
    </div>
</div>
@endsection
