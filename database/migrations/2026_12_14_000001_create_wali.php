<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Akun portal wali santri. Satu akun per nomor HP, satu akun bisa punya beberapa anak. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wali', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('no_hp', 15)->unique(); // format 62812...
            $table->string('password');
            $table->boolean('aktif')->default(true);
            $table->timestamp('terakhir_masuk')->nullable();
            // Untuk tanda "belum dibaca" di menu Informasi.
            $table->timestamp('info_dibaca_pada')->nullable();
            $table->timestamp('keuangan_dibaca_pada')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('wali_santri', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wali_id')->constrained('wali')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->unique(['wali_id', 'santri_id']);
        });

        // Pengumuman khusus wali santri: tampil di portal wali, tidak di situs publik.
        Schema::table('pengumuman', function (Blueprint $table) {
            $table->enum('sasaran', ['publik', 'internal', 'wali'])->default('publik')->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengumuman', function (Blueprint $table) {
            $table->enum('sasaran', ['publik', 'internal'])->default('publik')->change();
        });
        Schema::dropIfExists('wali_santri');
        Schema::dropIfExists('wali');
    }
};
