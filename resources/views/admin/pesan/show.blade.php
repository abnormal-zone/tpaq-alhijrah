@extends('layouts.app', ['judul' => $pesan->judul])
@php($F = \App\Support\Format::class)
@php($total = $penerima->count())

@section('isi')
<a class="kembali" href="{{ route('admin.pesan.index') }}"><x-ikon n="panah" u="16" /> Pesan WhatsApp</a>
<div class="kepala-halaman">
    <div><h1>{{ $pesan->judul }}</h1><p>{{ \App\Models\PesanWa::JENIS[$pesan->jenis] }} · {{ $pesan->namaSasaran() }}{{ $pesan->bulan ? ' · '.$F::bulan($pesan->bulan) : '' }}</p></div>
    <form method="post" action="{{ route('admin.pesan.destroy', $pesan) }}" onsubmit="return confirm('Hapus pesan ini beserta riwayat pengirimannya?')">@csrf @method('delete')<button class="tombol sekunder kecil">Hapus</button></form>
</div>

<div class="kartu" style="padding:14px 16px">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:8px">
        <strong><span id="n-kirim">{{ $terkirim }}</span> dari {{ $total }} terkirim</strong>
        @if($tanpaNomor)<span class="kecil" style="color:var(--merah)">{{ $tanpaNomor }} tanpa nomor WA</span>@endif
    </div>
    <div class="progres"><span id="bar" style="width:{{ $total ? round($terkirim / $total * 100) : 0 }}%"></span></div>
    <button type="button" class="tombol emas penuh besar" id="berikut" style="margin-top:12px"><x-ikon n="telepon" /> Kirim ke berikutnya</button>
    <div class="bantuan">WhatsApp terbuka dengan pesan siap kirim. Tekan kirim di WhatsApp, lalu kembali ke halaman ini untuk orang tua berikutnya.</div>
</div>

<div class="kartu tabel">
    @foreach($penerima as $r)
        <div class="penerima {{ $r->dikirim_pada ? 'sudah' : '' }}" data-url="{{ $r->tautanWa() }}" data-tandai="{{ route('admin.pesan.tandai', [$pesan, $r]) }}">
            <div class="baris-daftar" style="border:0">
                <span class="lingkar status" aria-hidden="true"><x-ikon n="centang" u="16" /></span>
                <div class="isi"><strong>{{ $r->nama_santri }}</strong>
                    <span>@if($r->nomor)+{{ $r->nomor }}@else<span style="color:var(--merah)">Belum ada nomor WA</span>@endif
                        <span class="waktu">{{ $r->dikirim_pada ? ' · terkirim '.$r->dikirim_pada->format('d/m H.i') : '' }}</span></span>
                </div>
                @if($r->nomor)
                    <a class="tombol kecil kirim" href="{{ $r->tautanWa() }}" target="_blank" rel="noopener">{{ $r->dikirim_pada ? 'Kirim lagi' : 'Kirim' }}</a>
                @elseif($r->santri_id)
                    <a class="tombol kecil sekunder" href="{{ route('admin.santri.edit', $r->santri_id) }}">Isi nomor</a>
                @endif
            </div>
            <details class="isi-pesan"><summary>Lihat pesan</summary><pre>{{ $r->isi }}</pre>
                @if($r->dikirim_pada)<button type="button" class="tombol kecil sekunder batal">Tandai belum terkirim</button>@endif
            </details>
        </div>
    @endforeach
</div>

<script>
(function () {
    const token = '{{ csrf_token() }}', total = {{ $total }};
    const tandai = (row, kirim) => fetch(row.dataset.tandai, {
        method: 'POST', headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json'},
        body: JSON.stringify({terkirim: kirim})
    }).then(r => r.json()).then(j => {
        row.classList.toggle('sudah', kirim);
        document.getElementById('n-kirim').textContent = j.terkirim;
        document.getElementById('bar').style.width = Math.round(j.terkirim / total * 100) + '%';
        const a = row.querySelector('.kirim'); if (a) a.textContent = kirim ? 'Kirim lagi' : 'Kirim';
        row.querySelector('.waktu').textContent = kirim ? ' · terkirim baru saja' : '';
    });
    document.querySelectorAll('.penerima').forEach(row => {
        row.querySelector('.kirim')?.addEventListener('click', () => tandai(row, true));
        row.querySelector('.batal')?.addEventListener('click', () => tandai(row, false));
    });
    document.getElementById('berikut').addEventListener('click', () => {
        const row = [...document.querySelectorAll('.penerima:not(.sudah)')].find(r => r.dataset.url);
        if (!row) { alert('Semua orang tua yang punya nomor WA sudah dikirimi.'); return; }
        row.scrollIntoView({block: 'center'});
        window.open(row.dataset.url, '_blank', 'noopener');
        tandai(row, true);
    });
})();
</script>
@endsection
