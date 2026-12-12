@if(auth()->user()->is_admin)
@php($r = (string) request()->route()?->getName())
<nav class="tab-keuangan" aria-label="Keuangan">
    @foreach([['keuangan.index', 'Ringkasan', $r === 'keuangan.index' || str_starts_with($r, 'keuangan.laporan')], ['spp.index', 'SPP', str_starts_with($r, 'spp.')], ['admin.gaji.index', 'Gaji ustadz', str_starts_with($r, 'admin.gaji')], ['keuangan.kas', 'Kas lain-lain', str_starts_with($r, 'keuangan.kas')]] as [$rt, $l, $aktif])
        <a href="{{ route($rt) }}" class="{{ $aktif ? 'aktif' : '' }}" @if($aktif) aria-current="page" @endif>{{ $l }}</a>
    @endforeach
</nav>
@endif
