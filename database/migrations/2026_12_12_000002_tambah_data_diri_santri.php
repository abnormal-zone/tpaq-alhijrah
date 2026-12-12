<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Data diri sesuai Formulir Pendaftaran Santri TPAQ Masjid Al-Hijrah. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('santri', function (Blueprint $table) {
            $table->string('tempat_lahir', 100)->nullable()->after('jenis_kelamin');
            $table->unsignedTinyInteger('anak_ke')->nullable()->after('tanggal_lahir');
            $table->unsignedTinyInteger('dari_bersaudara')->nullable()->after('anak_ke');

            foreach (['ayah', 'ibu'] as $o) {
                $table->string('nama_'.$o, 100)->nullable();
                $table->string('tempat_lahir_'.$o, 100)->nullable();
                $table->date('tanggal_lahir_'.$o)->nullable();
                $table->string('pekerjaan_'.$o, 100)->nullable();
                $table->string('alamat_'.$o, 255)->nullable();
            }

            $table->string('foto')->nullable();
            $table->boolean('berkas_akta')->default(false);
            $table->boolean('berkas_kk')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('santri', function (Blueprint $table) {
            $kolom = ['tempat_lahir', 'anak_ke', 'dari_bersaudara', 'foto', 'berkas_akta', 'berkas_kk'];
            foreach (['ayah', 'ibu'] as $o) {
                array_push($kolom, 'nama_'.$o, 'tempat_lahir_'.$o, 'tanggal_lahir_'.$o, 'pekerjaan_'.$o, 'alamat_'.$o);
            }
            $table->dropColumn($kolom);
        });
    }
};
