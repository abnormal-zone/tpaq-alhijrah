@extends('layouts.app', ['judul' => 'Akun'])

@section('isi')
<div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
    <h1 style="margin:0">Akun pengurus</h1>
    <a class="tombol" href="{{ route('admin.user.create') }}">Tambah akun</a>
</div>
<div class="kartu" style="padding:0;margin-top:12px">
<table>
    <thead><tr><th>Nama</th><th>Peran</th><th></th></tr></thead>
    <tbody>
    @foreach($users as $u)
        <tr>
            <td>{{ $u->nama }} @unless($u->aktif)<span class="lencana">Nonaktif</span>@endunless
                <div class="kecil abu">{{ $u->username }}</div></td>
            <td>{{ implode(', ', $u->daftarPeran()) ?: '-' }}</td>
            <td class="kanan"><a href="{{ route('admin.user.edit', $u) }}">Ubah</a></td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
@endsection
