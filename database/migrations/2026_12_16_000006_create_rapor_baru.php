<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Rapor format sekolah: pengetahuan (PG CBT + esai guru), keterampilan, ekskul.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajarans', function (Blueprint $table) {
            // Porsi PG (nilai CBT) dalam nilai pengetahuan UTS/UAS; sisanya esai.
            $table->unsignedTinyInteger('persen_pg')->default(70);
            // Bobot kolom rapor untuk nilai akhir (total 100).
            $table->unsignedTinyInteger('bobot_nh')->default(30);
            $table->unsignedTinyInteger('bobot_uts_p')->default(15);
            $table->unsignedTinyInteger('bobot_uts_k')->default(10);
            $table->unsignedTinyInteger('bobot_uas_p')->default(30);
            $table->unsignedTinyInteger('bobot_uas_k')->default(15);
        });

        Schema::create('nilai_rapors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajaran_id')->constrained()->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained()->cascadeOnDelete();
            $table->decimal('uts_esai', 5, 2)->nullable();
            $table->decimal('uts_keterampilan', 5, 2)->nullable();
            $table->decimal('uas_esai', 5, 2)->nullable();
            $table->decimal('uas_keterampilan', 5, 2)->nullable();
            $table->timestamps();
            $table->unique(['pengajaran_id', 'siswa_id']);
        });

        Schema::create('ekskul_siswas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained()->cascadeOnDelete();
            $table->string('nama');
            $table->string('predikat', 2)->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->index(['siswa_id', 'tahun_ajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ekskul_siswas');
        Schema::dropIfExists('nilai_rapors');
        Schema::table('pengajarans', function (Blueprint $table) {
            $table->dropColumn(['persen_pg', 'bobot_nh', 'bobot_uts_p', 'bobot_uts_k', 'bobot_uas_p', 'bobot_uas_k']);
        });
    }
};
