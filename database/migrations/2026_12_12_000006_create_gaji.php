<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Honor per kehadiran yang berlaku sekarang. Rekap yang dikunci menyimpan salinannya sendiri.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('honor_per_hadir')->default(0);
        });

        Schema::create('gaji', function (Blueprint $table) {
            $table->id();
            $table->char('bulan', 7);
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('jumlah_hadir')->default(0);
            $table->unsignedInteger('honor_per_hadir')->default(0);
            $table->unsignedInteger('tambahan')->default(0);
            $table->unsignedInteger('potongan')->default(0);
            $table->string('catatan', 255)->nullable();
            $table->timestamp('dikunci_pada')->nullable();
            $table->timestamp('dibayar_pada')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['bulan', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gaji');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('honor_per_hadir'));
    }
};
