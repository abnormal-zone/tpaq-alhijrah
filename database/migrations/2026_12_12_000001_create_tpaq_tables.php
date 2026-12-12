<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('santri', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->date('tanggal_lahir')->nullable();
            $table->string('alamat', 255)->nullable();
            $table->string('nama_wali', 100)->nullable();
            $table->string('wa_wali', 20)->nullable();
            $table->date('tanggal_masuk');
            $table->enum('status', ['aktif', 'cuti', 'keluar', 'lulus'])->default('aktif')->index();
            $table->timestamps();
        });

        Schema::create('kelompok', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('program', 50);
            $table->foreignId('ustadz_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        Schema::create('keanggotaan_kelompok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->foreignId('kelompok_id')->constrained('kelompok')->cascadeOnDelete();
            $table->date('mulai');
            $table->date('selesai')->nullable();
            $table->timestamps();
            $table->index(['kelompok_id', 'mulai', 'selesai']);
            $table->index(['santri_id', 'selesai']);
        });

        Schema::create('sesi', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('kelompok_id')->constrained('kelompok')->cascadeOnDelete();
            $table->foreignId('ustadz_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diisi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diisi_pada')->nullable();
            $table->timestamps();
            $table->unique(['tanggal', 'kelompok_id']);
        });

        Schema::create('absensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->constrained('sesi')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->enum('status', ['H', 'I', 'S', 'A'])->default('H');
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
            $table->unique(['sesi_id', 'santri_id']);
        });

        Schema::create('bulan_libur', function (Blueprint $table) {
            $table->id();
            $table->char('bulan', 7)->unique(); // YYYY-MM
            $table->string('keterangan', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('tagihan_spp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->char('bulan', 7); // YYYY-MM
            $table->unsignedInteger('nominal');
            $table->enum('status', ['belum', 'lunas', 'batal'])->default('belum')->index();
            $table->string('alasan_batal', 255)->nullable();
            $table->timestamps();
            $table->unique(['santri_id', 'bulan']);
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('cara_bayar', ['tunai', 'transfer']);
            $table->unsignedInteger('jumlah');
            $table->string('bukti')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('dibatalkan')->default(false);
            $table->string('alasan_batal', 255)->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->timestamps();
            $table->index(['tanggal', 'dibatalkan']);
        });

        Schema::create('pembayaran_tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->constrained('pembayaran')->cascadeOnDelete();
            $table->foreignId('tagihan_id')->constrained('tagihan_spp')->cascadeOnDelete();
            $table->unique(['pembayaran_id', 'tagihan_id']);
        });

        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->text('isi');
            $table->string('gambar')->nullable();
            $table->enum('sasaran', ['publik', 'internal'])->default('publik');
            $table->enum('status', ['draf', 'terbit'])->default('draf');
            $table->dateTime('terbit_pada')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['sasaran', 'status', 'terbit_pada']);
        });

        Schema::create('halaman', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('judul', 150);
            $table->text('isi')->nullable();
            $table->timestamps();
        });

        Schema::create('log_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 30);
            $table->string('model', 50);
            $table->unsignedBigInteger('model_id');
            $table->json('sebelum')->nullable();
            $table->json('sesudah')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['model', 'model_id']);
        });
    }

    public function down(): void
    {
        foreach (['log_audit', 'halaman', 'pengumuman', 'pembayaran_tagihan', 'pembayaran', 'tagihan_spp',
            'bulan_libur', 'absensi', 'sesi', 'keanggotaan_kelompok', 'kelompok', 'santri'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
