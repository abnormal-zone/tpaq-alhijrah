@extends('layouts.app', ['judul' => 'Log audit'])

@section('isi')
<h1>Log audit</h1>
<form method="get" class="baris-form" style="margin-bottom:12px">
    <div><label for="model">Jenis data</label>
        <select id="model" name="model">
            <option value="">Semua</option>
            @foreach(['Santri' => 'Santri', 'Tagihan' => 'Tagihan SPP', 'Pembayaran' => 'Pembayaran'] as $k => $l)
                <option value="{{ $k }}" @selected($model === $k)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <button class="tombol sekunder">Saring</button>
</form>
@forelse($daftar as $log)
    <div class="kartu">
        <div><strong>{{ ucfirst($log->aksi) }} {{ $log->model }} #{{ $log->model_id }}</strong>
            <span class="kecil abu">· {{ $log->user?->nama ?? 'Sistem' }} · {{ $log->created_at?->format('d/m/Y H.i') }}</span></div>
        @if($log->keterangan)<div class="kecil">{{ $log->keterangan }}</div>@endif
        <details class="kecil" style="margin-top:4px"><summary>Rincian</summary>
            <div class="tabel-gulir"><table>
                <tr><th>Kolom</th><th>Sebelum</th><th>Sesudah</th></tr>
                @foreach(array_unique(array_merge(array_keys($log->sebelum ?? []), array_keys($log->sesudah ?? []))) as $kolom)
                    <tr><td>{{ $kolom }}</td><td>{{ is_scalar($log->sebelum[$kolom] ?? null) ? $log->sebelum[$kolom] : '' }}</td><td>{{ is_scalar($log->sesudah[$kolom] ?? null) ? $log->sesudah[$kolom] : '' }}</td></tr>
                @endforeach
            </table></div>
        </details>
    </div>
@empty
    <p class="abu">Belum ada catatan.</p>
@endforelse
{{ $daftar->links('partials.paginasi') }}
@endsection
