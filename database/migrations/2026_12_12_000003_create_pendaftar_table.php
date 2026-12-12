<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pendaftaran santri baru lewat formulir online. Admin menerima (menjadi santri) atau menolak. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftar', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->unsignedTinyInteger('anak_ke')->nullable();
            $table->unsignedTinyInteger('dari_bersaudara')->nullable();
            $table->string('alamat', 255)->nullable();
            foreach (['ayah', 'ibu'] as $o) {
                $table->string('nama_'.$o, 100)->nullable();
                $table->string('tempat_lahir_'.$o, 100)->nullable();
                $table->date('tanggal_lahir_'.$o)->nullable();
                $table->string('pekerjaan_'.$o, 100)->nullable();
                $table->string('alamat_'.$o, 255)->nullable();
            }
            $table->string('nama_wali', 100)->nullable();
            $table->string('wa_wali', 20);
            $table->string('foto')->nullable();
            $table->timestamp('setuju_pada');
            $table->enum('status', ['baru', 'diterima', 'ditolak'])->default('baru')->index();
            $table->string('catatan', 255)->nullable();
            $table->foreignId('santri_id')->nullable()->constrained('santri')->nullOnDelete();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftar');
    }
};
