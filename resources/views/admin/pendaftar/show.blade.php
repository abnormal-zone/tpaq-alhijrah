@extends('layouts.app', ['judul' => 'Pendaftar '.$p->nama])
@php($F = \App\Support\Format::class)
@php($ttl = fn ($tempat, $tgl) => trim(($tempat ?: '').($tempat && $tgl ? ', ' : '').($tgl ? $F::tanggal($tgl) : '')) ?: '-')

@section('isi')
<a class="kembali" href="{{ route('admin.pendaftar.index', ['status' => $p->status]) }}"><x-ikon n="panah" u="16" /> Pendaftar</a>
<div style="display:flex;gap:14px;align-items:center;margin-bottom:14px">
    @if($p->foto)
        <img src="{{ route('admin.pendaftar.foto', $p) }}" alt="Foto {{ $p->nama }}" style="width:66px;height:88px;object-fit:cover;box-shadow:var(--bayang)">
    @else
        <span class="avatar {{ $p->jenis_kelamin === 'P' ? 'p' : '' }}" style="width:60px;height:60px;font-size:1.2rem">{{ $F::inisial($p->nama) }}</span>
    @endif
    <div>
        <h1 style="margin-bottom:4px">{{ $p->nama }}</h1>
        <span class="lencana {{ ['baru' => 'kuning', 'diterima' => 'hijau', 'ditolak' => 'merah'][$p->status] }}">{{ \App\Models\Pendaftar::STATUS[$p->status] }}</span>
        <span class="kecil abu">No. {{ str_pad($p->id, 4, '0', STR_PAD_LEFT) }} · dikirim {{ $F::tanggal($p->created_at, true) }} {{ $p->created_at->format('H.i') }}</span>
    </div>
</div>

@if($kembar->count() && $p->status === 'baru')
    <div class="pesan info"><x-ikon n="peringatan" /> <div>Sudah ada santri bernama sama:
        @foreach($kembar as $s)<a href="{{ route('admin.santri.show', $s) }}">{{ $s->nama }}</a> ({{ $s->tanggal_lahir ? $F::tanggal($s->tanggal_lahir) : 'tgl lahir -' }}, {{ \App\Models\Santri::STATUS[$s->status] }})@if(! $loop->last), @endif @endforeach.
        Pastikan bukan pendaftaran ganda.</div></div>
@endif

<div class="grid grid-2" style="align-items:start">
    <div class="kartu tabel">
        <div class="kartu-judul" style="padding:14px 16px 0"><h3>Data murid</h3></div>
        <table class="detail">
            <tr><th>Tempat, tgl lahir</th><td>{{ $ttl($p->tempat_lahir, $p->tanggal_lahir) }}</td></tr>
            <tr><th>Jenis kelamin</th><td>{{ $p->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
            <tr><th>Anak ke</th><td>{{ $p->anak_ke ? $p->anak_ke.($p->dari_bersaudara ? ' dari '.$p->dari_bersaudara.' bersaudara' : '') : '-' }}</td></tr>
            <tr><th>Alamat</th><td>{{ $p->alamat ?: '-' }}</td></tr>
        </table>
    </div>
    <div class="kartu tabel">
        <div class="kartu-judul" style="padding:14px 16px 0"><h3>Orang tua/wali</h3></div>
        <table class="detail">
            @foreach(['ayah' => 'Ayah', 'ibu' => 'Ibu'] as $o => $label)
                <tr><th>{{ $label }}</th><td>
                    <strong>{{ $p->{'nama_'.$o} ?: '-' }}</strong>
                    @if($p->{'nama_'.$o})
                        @php($rinci = collect([$ttl($p->{'tempat_lahir_'.$o}, $p->{'tanggal_lahir_'.$o}), $p->{'pekerjaan_'.$o}])->reject(fn ($x) => ! $x || $x === '-')->implode(' · '))
                        @if($rinci)<div class="kecil abu">{{ $rinci }}</div>@endif
                        @if($p->{'alamat_'.$o})<div class="kecil abu">{{ $p->{'alamat_'.$o} }}</div>@endif
                    @endif
                </td></tr>
            @endforeach
            @if($p->nama_wali)<tr><th>Wali</th><td>{{ $p->nama_wali }}</td></tr>@endif
            <tr><th>No. Tlp/WA</th><td><a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $p->wa_wali)) }}" rel="noopener" target="_blank">{{ $p->wa_wali }}</a></td></tr>
            <tr><th>Persetujuan</th><td><span class="lencana hijau">Disetujui</span> <span class="kecil abu">{{ $F::tanggal($p->setuju_pada) }}</span></td></tr>
        </table>
    </div>
</div>

@if($p->status === 'baru')
<div class="grid grid-2" style="align-items:start">
    <form method="post" action="{{ route('admin.pendaftar.terima', $p) }}" class="kartu">
        @csrf
        <div class="kartu-judul"><h3>Terima jadi santri</h3><span class="lingkar" style="width:38px;height:38px;background:var(--hijau-muda);color:var(--hijau)"><x-ikon n="centang" u="18" /></span></div>
        <div class="medan"><label for="kelompok_id">Kelompok</label>
            <select id="kelompok_id" name="kelompok_id">
                <option value="">Belum ditentukan</option>
                @foreach($daftarKelompok as $k)<option value="{{ $k->id }}">{{ $k->nama }}</option>@endforeach
            </select>
        </div>
        <div class="medan"><label for="tanggal_masuk">Tanggal masuk</label><input type="date" id="tanggal_masuk" name="tanggal_masuk" value="{{ today()->toDateString() }}" required>
            <div class="bantuan">SPP mulai ditagih bulan berikutnya, kecuali masuk tanggal 1.</div></div>
        <button class="tombol penuh" onclick="this.disabled=true;this.form.submit()"><x-ikon n="centang" /> Terima</button>
    </form>
    <form method="post" action="{{ route('admin.pendaftar.tolak', $p) }}" class="kartu">
        @csrf
        <div class="kartu-judul"><h3>Tolak</h3><span class="lingkar" style="width:38px;height:38px;background:var(--merah-muda);color:var(--merah)"><x-ikon n="peringatan" u="18" /></span></div>
        <div class="medan"><label for="catatan">Alasan</label><input type="text" id="catatan" name="catatan" maxlength="255" required placeholder="Contoh: pendaftaran ganda"></div>
        <button class="tombol bahaya penuh" onclick="return confirm('Tolak pendaftaran ini?')">Tolak</button>
    </form>
</div>
@else
<div class="kartu">
    @if($p->status === 'diterima')
        Diterima oleh {{ $p->pemroses?->nama ?? '-' }} pada {{ $F::tanggal($p->diproses_pada) }}.
        @if($p->santri)<a href="{{ route('admin.santri.show', $p->santri) }}">Buka data santri</a>@endif
    @else
        Ditolak oleh {{ $p->pemroses?->nama ?? '-' }} pada {{ $F::tanggal($p->diproses_pada) }}. Alasan: {{ $p->catatan }}
    @endif
</div>
@endif
@endsection
