{{-- Bagian data diri sesuai Formulir Pendaftaran. Variabel: $m (model), $fotoUrl (opsional), $waWajib (opsional) --}}
@php
    $v = fn ($k) => old($k, $m->{$k});
    $tgl = fn ($k) => old($k, $m->{$k}?->toDateString());
    $waWajib = $waWajib ?? false;
@endphp
<section class="kartu">
    <div class="kartu-judul"><h3>Data murid</h3><span class="lingkar" style="width:38px;height:38px;background:var(--hijau-muda);color:var(--hijau)"><x-ikon n="pengguna" u="18" /></span></div>
    <div class="medan"><label for="nama">Nama lengkap *</label><input type="text" id="nama" name="nama" value="{{ $v('nama') }}" required maxlength="100" autocomplete="off"></div>
    <div class="grid grid-2">
        <div class="medan"><label for="tempat_lahir">Tempat lahir</label><input type="text" id="tempat_lahir" name="tempat_lahir" value="{{ $v('tempat_lahir') }}" maxlength="100"></div>
        <div class="medan"><label for="tanggal_lahir">Tanggal lahir</label><input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ $tgl('tanggal_lahir') }}" max="{{ today()->subDay()->toDateString() }}"></div>
    </div>
    <div class="grid grid-2">
        <div class="medan"><label for="jenis_kelamin">Jenis kelamin *</label>
            <select id="jenis_kelamin" name="jenis_kelamin" required>
                @unless($m->exists)<option value="" @selected(! $v('jenis_kelamin'))>Pilih</option>@endunless
                <option value="L" @selected($v('jenis_kelamin') === 'L')>Laki-laki</option>
                <option value="P" @selected($v('jenis_kelamin') === 'P')>Perempuan</option>
            </select>
        </div>
        <div class="medan"><label for="anak_ke">Anak ke</label>
            <div style="display:flex;align-items:center;gap:8px">
                <input type="number" id="anak_ke" name="anak_ke" value="{{ $v('anak_ke') }}" min="1" max="30" inputmode="numeric">
                <span class="abu">dari</span>
                <input type="number" id="dari_bersaudara" name="dari_bersaudara" value="{{ $v('dari_bersaudara') }}" min="1" max="30" inputmode="numeric" aria-label="Jumlah bersaudara">
            </div>
        </div>
    </div>
    <div class="medan"><label for="alamat">Alamat</label><input type="text" id="alamat" name="alamat" value="{{ $v('alamat') }}" maxlength="255"></div>
    <div class="medan" style="margin-bottom:0">
        <label for="foto">Foto 2x3 murid</label>
        @if(! empty($fotoUrl))
            <div style="display:flex;gap:12px;align-items:center;margin-bottom:8px"><img src="{{ $fotoUrl }}" alt="" style="width:60px;height:80px;object-fit:cover"><span class="kecil abu">Unggah foto baru untuk mengganti.</span></div>
        @endif
        <input type="file" id="foto" name="foto" accept="image/*">
        <div class="bantuan">Boleh langsung dari kamera HP. Foto diperkecil otomatis.</div>
    </div>
</section>

@foreach(['ayah' => 'Ayah', 'ibu' => 'Ibu'] as $o => $label)
<section class="kartu">
    <div class="kartu-judul"><h3>Data {{ strtolower($label) }}</h3><span class="lingkar" style="width:38px;height:38px;background:var(--emas-muda);color:#8a5a10"><x-ikon n="pengguna" u="18" /></span></div>
    <div class="medan"><label for="nama_{{ $o }}">Nama {{ strtolower($label) }}</label><input type="text" id="nama_{{ $o }}" name="nama_{{ $o }}" value="{{ $v('nama_'.$o) }}" maxlength="100"></div>
    <div class="grid grid-2">
        <div class="medan"><label for="tempat_lahir_{{ $o }}">Tempat lahir</label><input type="text" id="tempat_lahir_{{ $o }}" name="tempat_lahir_{{ $o }}" value="{{ $v('tempat_lahir_'.$o) }}" maxlength="100"></div>
        <div class="medan"><label for="tanggal_lahir_{{ $o }}">Tanggal lahir</label><input type="date" id="tanggal_lahir_{{ $o }}" name="tanggal_lahir_{{ $o }}" value="{{ $tgl('tanggal_lahir_'.$o) }}"></div>
    </div>
    <div class="medan"><label for="pekerjaan_{{ $o }}">Pekerjaan</label><input type="text" id="pekerjaan_{{ $o }}" name="pekerjaan_{{ $o }}" value="{{ $v('pekerjaan_'.$o) }}" maxlength="100"></div>
    <div class="medan" style="margin-bottom:0"><label for="alamat_{{ $o }}">Alamat sekarang</label><input type="text" id="alamat_{{ $o }}" name="alamat_{{ $o }}" value="{{ $v('alamat_'.$o) }}" maxlength="255" placeholder="Kosongkan jika sama dengan alamat murid"></div>
</section>
@endforeach

<section class="kartu">
    <div class="kartu-judul"><h3>Kontak</h3><span class="lingkar" style="width:38px;height:38px;background:var(--biru-muda);color:var(--biru)"><x-ikon n="telepon" u="18" /></span></div>
    <div class="grid grid-2">
        <div class="medan"><label for="wa_wali">No. Tlp/WA orang tua/wali{{ $waWajib ? ' *' : '' }}</label><input type="text" id="wa_wali" name="wa_wali" inputmode="tel" value="{{ $v('wa_wali') }}" maxlength="20" placeholder="08..." @required($waWajib)></div>
        <div class="medan"><label for="nama_wali">Nama wali</label><input type="text" id="nama_wali" name="nama_wali" value="{{ $v('nama_wali') }}" maxlength="100">
            <div class="bantuan">Isi jika yang mengurus bukan ayah atau ibu.</div></div>
    </div>
</section>
