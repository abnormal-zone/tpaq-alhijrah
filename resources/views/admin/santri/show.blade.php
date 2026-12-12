@extends('layouts.app', ['judul' => $santri->nama])
@php($F = \App\Support\Format::class)

@section('isi')
<a class="kembali" href="{{ route('admin.santri.index') }}"><x-ikon n="panah" u="16" /> Semua santri</a>
<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap">
    <div style="display:flex;gap:14px;align-items:center">
        @if($santri->foto)
            <img src="{{ route('admin.santri.foto', $santri) }}" alt="Foto {{ $santri->nama }}" style="width:66px;height:88px;object-fit:cover;box-shadow:var(--bayang)">
        @else
            <span class="avatar {{ $santri->jenis_kelamin === 'P' ? 'p' : '' }}" style="width:60px;height:60px;font-size:1.2rem">{{ $F::inisial($santri->nama) }}</span>
        @endif
        <div>
            <h1 style="margin-bottom:4px">{{ $santri->nama }}</h1>
            <span class="lencana {{ $santri->status === 'aktif' ? 'hijau' : '' }}">{{ \App\Models\Santri::STATUS[$santri->status] }}</span>
            <span class="lencana">{{ $santri->keanggotaanAktif?->kelompok?->nama ?? 'Belum ada kelompok' }}</span>
        </div>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
        <a class="tombol sekunder kecil" href="{{ route('admin.santri.edit', $santri) }}">Ubah data</a>
        <a class="tombol sekunder kecil" href="{{ route('spp.santri', $santri) }}">SPP</a>
        <a class="tombol sekunder kecil" href="{{ route('absensi.rekap.santri', $santri) }}">Absensi</a>
    </div>
</div>

@php($ttl = fn ($tempat, $tgl) => trim(($tempat ?: '').($tempat && $tgl ? ', ' : '').($tgl ? $F::tanggal($tgl) : '')) ?: '-')
<div class="grid grid-2" style="margin-top:12px;align-items:start">
    <div class="kartu tabel">
        <div class="kartu-judul" style="padding:14px 16px 0"><h3>Data murid</h3></div>
        <table class="detail">
            <tr><th>Tempat, tgl lahir</th><td>{{ $ttl($santri->tempat_lahir, $santri->tanggal_lahir) }}</td></tr>
            <tr><th>Jenis kelamin</th><td>{{ $santri->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
            <tr><th>Anak ke</th><td>{{ $santri->anak_ke ? $santri->anak_ke.($santri->dari_bersaudara ? ' dari '.$santri->dari_bersaudara.' bersaudara' : '') : '-' }}</td></tr>
            <tr><th>Alamat</th><td>{{ $santri->alamat ?: '-' }}</td></tr>
            <tr><th>Tanggal masuk</th><td>{{ $F::tanggal($santri->tanggal_masuk) }}</td></tr>
            <tr><th>Berkas</th><td>
                <span class="lencana {{ $santri->berkas_akta ? 'hijau' : 'kuning' }}">Akte {{ $santri->berkas_akta ? 'ada' : 'belum' }}</span>
                <span class="lencana {{ $santri->berkas_kk ? 'hijau' : 'kuning' }}">KK {{ $santri->berkas_kk ? 'ada' : 'belum' }}</span>
            </td></tr>
        </table>
    </div>
    <div class="kartu tabel">
        <div class="kartu-judul" style="padding:14px 16px 0"><h3>Orang tua/wali</h3></div>
        <table class="detail">
            @foreach(['ayah' => 'Ayah', 'ibu' => 'Ibu'] as $o => $label)
                <tr><th>{{ $label }}</th><td>
                    <strong>{{ $santri->{'nama_'.$o} ?: '-' }}</strong>
                    @if($santri->{'nama_'.$o})
                        @php($rinci = collect([$ttl($santri->{'tempat_lahir_'.$o}, $santri->{'tanggal_lahir_'.$o}), $santri->{'pekerjaan_'.$o}])->reject(fn ($x) => ! $x || $x === '-')->implode(' · '))
                        @if($rinci)<div class="kecil abu">{{ $rinci }}</div>@endif
                        @if($santri->{'alamat_'.$o})<div class="kecil abu">{{ $santri->{'alamat_'.$o} }}</div>@endif
                    @endif
                </td></tr>
            @endforeach
            @if($santri->nama_wali)<tr><th>Wali</th><td>{{ $santri->nama_wali }}</td></tr>@endif
            <tr><th>No. Tlp/WA</th><td>@if($santri->wa_wali)<a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $santri->wa_wali)) }}" rel="noopener" target="_blank">{{ $santri->wa_wali }}</a>@else - @endif</td></tr>
        </table>
    </div>
</div>

<h2>Kelompok</h2>
@if(in_array($santri->status, ['aktif', 'cuti']))
<form method="post" action="{{ route('admin.santri.pindah', $santri) }}" class="kartu">
    @csrf
    <strong>{{ $santri->keanggotaanAktif ? 'Pindahkan ke kelompok lain' : 'Masukkan ke kelompok' }}</strong>
    <div class="baris-form" style="margin-top:8px">
        <div><label for="kelompok_id">Kelompok</label>
            <select id="kelompok_id" name="kelompok_id" required>
                @foreach($daftarKelompok as $k)
                    @continue($santri->keanggotaanAktif && $santri->keanggotaanAktif->kelompok_id === $k->id)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="mulai">Mulai tanggal</label><input type="date" id="mulai" name="mulai" value="{{ today()->toDateString() }}" required></div>
        <button class="tombol">Simpan</button>
    </div>
    <div class="bantuan">Keanggotaan lama ditutup sehari sebelum tanggal mulai. Riwayat tetap tersimpan.</div>
</form>
@endif

<div class="kartu tabel">
<table>
    <thead><tr><th>Kelompok</th><th>Mulai</th><th>Selesai</th></tr></thead>
    <tbody>
    @forelse($santri->keanggotaan as $k)
        <tr>
            <td>{{ $k->kelompok->nama }}</td>
            <td>{{ $F::tanggal($k->mulai) }}</td>
            <td>{!! $k->selesai ? e($F::tanggal($k->selesai)) : '<span class="lencana hijau">Sekarang</span>' !!}</td>
        </tr>
    @empty
        <tr><td colspan="3" class="abu">Belum masuk kelompok.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="kartu tabel">
    <div class="kartu-judul" style="padding:14px 16px 0"><h3>Perkembangan belajar</h3></div>
    @forelse($perkembangan as $pk)
        <div class="baris-daftar"><div class="isi"><strong>{{ \App\Support\Format::tanggal($pk->tanggal) }}</strong>
            <span>{{ collect([$pk->bacaan ? 'Bacaan: '.$pk->bacaan : null, $pk->hafalan ? 'Hafalan: '.$pk->hafalan : null, $pk->catatan])->filter()->implode(' · ') }}</span></div></div>
    @empty
        <div class="kosong" style="padding:18px">Belum ada catatan perkembangan. Ustadz mengisinya di menu Perkembangan.</div>
    @endforelse
</div>
<p class="kecil"><a href="{{ route('admin.audit.index', ['model' => 'Santri', 'id' => $santri->id]) }}">Lihat riwayat perubahan data</a></p>
@endsection
