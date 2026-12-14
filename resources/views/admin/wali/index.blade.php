@extends('layouts.app', ['judul' => 'Akun wali'])

@section('isi')
<div class="kepala-halaman">
    <div>
        <h1>Akun wali santri</h1>
        <p>Orang tua masuk ke <a href="{{ route('wali.masuk') }}" target="_blank">{{ route('wali.masuk') }}</a> memakai no. HP dan password, lalu bisa memasangnya sebagai aplikasi di HP.</p>
    </div>
    <a class="tombol sekunder" href="{{ route('admin.wali.create') }}"><x-ikon n="plus" u="18" /> Tambah manual</a>
</div>

@if($kredensial)
    <div class="kartu" style="border-color:var(--emas)">
        <div class="kartu-judul"><h3>Info masuk baru (hanya tampil sekali)</h3></div>
        <p class="kecil abu">Ketuk "Kirim WA" untuk membuka WhatsApp dengan pesan berisi alamat portal, no. HP, dan password. Catat dulu bila belum sempat mengirim.</p>
        <div class="tabel-gulir">
        <table>
            <thead><tr><th>Wali</th><th>Anak</th><th>Password</th><th></th></tr></thead>
            <tbody>
            @foreach($kredensial as $k)
                <tr>
                    <td>{{ $k['nama'] }}<div class="kecil abu">{{ $k['no_hp'] }}</div></td>
                    <td>{{ $k['anak'] }}</td>
                    <td><code style="font-size:1rem">{{ $k['password'] }}</code></td>
                    <td class="kanan"><a class="tombol kecil" href="{{ $k['wa'] }}" target="_blank" rel="noopener">Kirim WA</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </div>
@endif

@if($siapDibuat)
    <form method="post" action="{{ route('admin.wali.otomatis') }}" class="pesan info" style="align-items:center">
        @csrf
        <x-ikon n="pengguna" />
        <div style="flex:1"><strong>{{ $siapDibuat }} nomor WA wali</strong> dari data santri belum punya akun. Kakak dan adik dengan nomor yang sama otomatis masuk satu akun.</div>
        <button class="tombol kecil">Buat akun</button>
    </form>
@endif
@if($tanpaNomor)
    <p class="kecil abu">{{ $tanpaNomor }} santri aktif belum punya akun wali karena no. WA wali kosong atau tidak valid. Lengkapi di data santri, atau tambah akun manual.</p>
@endif

<form method="get" class="baris-form" style="margin:12px 0">
    <div><label for="cari">Cari nama wali, anak, atau no. HP</label><input type="search" id="cari" name="cari" value="{{ $cari }}"></div>
    <button class="tombol sekunder">Cari</button>
</form>

<div class="kartu tabel">
<table>
    <thead><tr><th>Wali</th><th>Anak</th><th>Terakhir masuk</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $w)
        <tr>
            <td>{{ $w->nama }} @unless($w->aktif)<span class="lencana">Nonaktif</span>@endunless
                <div class="kecil abu">{{ $w->no_tampil }}</div></td>
            <td>{{ $w->santri->pluck('nama')->implode(', ') ?: '-' }}</td>
            <td class="kecil">{{ $w->terakhir_masuk ? \App\Support\Format::tanggal($w->terakhir_masuk) : 'Belum pernah' }}</td>
            <td class="kanan" style="white-space:nowrap">
                <a href="{{ route('admin.wali.edit', $w) }}">Ubah</a>
                <form method="post" action="{{ route('admin.wali.reset', $w) }}" style="display:inline" onsubmit="return confirm('Atur ulang password {{ e($w->nama) }}? Password lama tidak bisa dipakai lagi.')">
                    @csrf <button class="tautan" style="margin-left:10px">Reset password</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="4" class="abu">Belum ada akun wali.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $daftar->links('partials.paginasi') }}
@endsection
