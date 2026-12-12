<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catatan perkembangan belajar santri oleh ustadz.
        Schema::create('perkembangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->foreignId('kelompok_id')->nullable()->constrained('kelompok')->nullOnDelete();
            $table->date('tanggal');
            $table->string('bacaan', 100)->nullable();
            $table->string('hafalan', 150)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['santri_id', 'tanggal']);
        });

        // Pesan WhatsApp ke orang tua. Satu pesan punya banyak penerima, isi sudah disesuaikan per santri.
        Schema::create('pesan_wa', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->enum('jenis', ['laporan', 'pengumuman', 'tunggakan']);
            $table->string('sasaran', 50); // semua, menunggak, atau kelompok:<id>
            $table->char('bulan', 7)->nullable();
            $table->text('templat');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pesan_wa_penerima', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesan_wa_id')->constrained('pesan_wa')->cascadeOnDelete();
            $table->foreignId('santri_id')->nullable()->constrained('santri')->nullOnDelete();
            $table->string('nama_santri', 100);
            $table->string('nomor', 20)->nullable();
            $table->text('isi');
            $table->timestamp('dikirim_pada')->nullable();
            $table->foreignId('dikirim_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_wa_penerima');
        Schema::dropIfExists('pesan_wa');
        Schema::dropIfExists('perkembangan');
    }
};
