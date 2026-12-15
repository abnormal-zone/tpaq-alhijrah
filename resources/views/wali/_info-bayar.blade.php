{{-- Cara membayar SPP. Rekening tampil bila admin sudah mengisinya. --}}
<div class="kartu info-bayar">
    <h3 style="margin-top:0">Cara membayar</h3>
    @if($info['rekening'])
        <div class="rekening">
            <div class="isi">
                <span>Transfer ke {{ $info['bank'] ?: 'rekening' }}@if($info['atas_nama']) a.n. {{ $info['atas_nama'] }}@endif</span>
                <strong id="no-rek">{{ $info['rekening'] }}</strong>
            </div>
            <button type="button" class="tombol kecil gelap" data-salin="{{ preg_replace('/\D/', '', $info['rekening']) }}"><x-ikon n="salin" u="16" /> Salin</button>
        </div>
        <p class="kecil abu">Atau bayar tunai ke bendahara TPAQ. Setelah transfer, kirim bukti ke bendahara agar dicatat lunas.</p>
    @else
        <p class="kecil abu">Bayar tunai ke bendahara TPAQ saat kegiatan belajar.</p>
    @endif
    <p class="kecil abu" style="margin-bottom:0">SPP {{ \App\Support\Format::rupiah(config('tpaq.nominal_spp')) }} per bulan, paling lambat tanggal {{ config('tpaq.batas_bayar_spp') }}. Satu kali bayar boleh untuk beberapa bulan sekaligus.</p>
</div>
<script>
document.querySelectorAll('[data-salin]').forEach(function (b) {
    b.addEventListener('click', function () {
        var teks = b.dataset.salin, asli = b.innerHTML;
        (navigator.clipboard ? navigator.clipboard.writeText(teks) : Promise.reject()).catch(function () {
            var t = document.createElement('textarea'); t.value = teks; document.body.appendChild(t); t.select();
            try { document.execCommand('copy'); } catch (e) {} t.remove();
        }).finally(function () { b.textContent = 'Tersalin'; setTimeout(function () { b.innerHTML = asli; }, 1800); });
    });
});
</script>
