@extends('layouts.app', ['judul' => 'Pesan WhatsApp'])
@php($F = \App\Support\Format::class)

@section('isi')
<div class="kepala-halaman">
    <div><h1>Pesan WhatsApp</h1><p>Kirim laporan perkembangan, pengumuman, atau pengingat SPP ke orang tua.</p></div>
    <a class="tombol" href="{{ route('admin.pesan.create') }}"><x-ikon n="plus" u="18" /> Buat pesan</a>
</div>
<div class="grid grid-3" style="margin-bottom:14px">
    @foreach(\App\Models\PesanWa::JENIS as $k => $l)
        <a class="kartu" href="{{ route('admin.pesan.create', ['jenis' => $k]) }}" style="display:flex;gap:12px;align-items:center;text-decoration:none;color:inherit;padding:14px 16px">
            <span class="lingkar" style="width:40px;height:40px;background:var(--hijau-muda);color:var(--hijau)"><x-ikon :n="['laporan' => 'grafik', 'pengumuman' => 'toa', 'tunggakan' => 'dompet'][$k]" u="18" /></span>
            <div><strong>{{ $l }}</strong><div class="kecil abu">{{ ['laporan' => 'Kehadiran, bacaan, hafalan per santri', 'pengumuman' => 'Libur, kegiatan, info umum', 'tunggakan' => 'Hanya ke orang tua yang menunggak'][$k] }}</div></div>
        </a>
    @endforeach
</div>
<div class="kartu tabel">
    @forelse($daftar as $p)
        <a class="baris-daftar" href="{{ route('admin.pesan.show', $p) }}">
            <div class="isi"><strong>{{ $p->judul }}</strong>
                <span>{{ \App\Models\PesanWa::JENIS[$p->jenis] }} · {{ $p->namaSasaran() }} · {{ $F::tanggal($p->created_at) }}</span>
                <div class="progres" style="margin-top:6px;max-width:260px"><span style="width:{{ $p->penerima_count ? round($p->terkirim_count / $p->penerima_count * 100) : 0 }}%"></span></div>
            </div>
            <span class="lencana {{ $p->terkirim_count >= $p->penerima_count ? 'hijau' : 'kuning' }}">{{ $p->terkirim_count }}/{{ $p->penerima_count }} terkirim</span>
        </a>
    @empty
        <div class="kosong"><span class="lingkar"><x-ikon n="toa" /></span>Belum ada pesan. Mulai dengan memilih jenis pesan di atas.</div>
    @endforelse
</div>
{{ $daftar->links('partials.paginasi') }}
@endsection
