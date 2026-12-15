{{-- Ajakan memasang portal wali sebagai aplikasi di HP (Android: tombol; iPhone: petunjuk). Tidak tampil bila sudah terpasang. --}}
<div class="pasang-app" id="pasang-app" hidden>
    <img src="/logo-128.png" alt="" width="44" height="44">
    <div class="isi">
        <strong>Pasang aplikasi Wali TPAQ</strong>
        <span id="pasang-teks">Simpan di layar HP agar mudah dibuka seperti aplikasi.</span>
    </div>
    <button type="button" class="tombol kecil emas" id="pasang-tombol" hidden>Pasang</button>
    <button type="button" class="tutup" id="pasang-tutup" aria-label="Tutup">&times;</button>
</div>
<script>
(function () {
    var kotak = document.getElementById('pasang-app');
    var tombol = document.getElementById('pasang-tombol');
    var teks = document.getElementById('pasang-teks');
    var terpasang = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    var ditutup = false;
    try { ditutup = localStorage.getItem('pasang-ditutup') === '1'; } catch (e) {}
    if (terpasang) return;

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw-wali.js', { scope: '/wali' }).catch(function () {});
    }

    var ajakan = null;
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        ajakan = e;
        if (ditutup) return;
        tombol.hidden = false;
        kotak.hidden = false;
    });
    tombol.addEventListener('click', function () {
        if (!ajakan) return;
        ajakan.prompt();
        ajakan.userChoice.finally(function () { ajakan = null; kotak.hidden = true; });
    });
    window.addEventListener('appinstalled', function () { kotak.hidden = true; });
    document.getElementById('pasang-tutup').addEventListener('click', function () {
        kotak.hidden = true;
        try { localStorage.setItem('pasang-ditutup', '1'); } catch (e) {}
    });

    // iPhone/iPad tidak punya tombol pasang otomatis: beri petunjuk manual.
    var ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
    if (ios && !ditutup) {
        teks.textContent = 'Ketuk tombol Bagikan di Safari, lalu pilih "Tambah ke Layar Utama".';
        kotak.hidden = false;
    }
})();
</script>
