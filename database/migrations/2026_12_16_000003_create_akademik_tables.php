<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pembagian tugas mengajar: guru X mengajar mapel Y di kelas Z, beserta bobot nilainya.
        Schema::create('pengajarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mapel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->unsignedTinyInteger('bobot_tugas')->default(15);
            $table->unsignedTinyInteger('bobot_ulangan_harian')->default(20);
            $table->unsignedTinyInteger('bobot_uts')->default(20);
            $table->unsignedTinyInteger('bobot_uas')->default(25);
            $table->unsignedTinyInteger('bobot_praktik')->default(20);
            $table->timestamps();
            $table->unique(['mapel_id', 'kelas_id']);
        });

        Schema::create('pertemuans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajaran_id')->constrained()->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedSmallInteger('pertemuan_ke')->nullable();
            $table->string('materi')->nullable();
            $table->timestamps();
            $table->index(['pengajaran_id', 'tanggal']);
        });

        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pertemuan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained()->cascadeOnDelete();
            $table->char('status', 1)->default('H'); // H / S / I / A
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['pertemuan_id', 'siswa_id']);
        });

        // Satu kegiatan penilaian, misalnya "Tugas 1", "UH Bab 2", "UTS".
        Schema::create('penilaians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajaran_id')->constrained()->cascadeOnDelete();
            $table->string('jenis', 20); // tugas / ulangan_harian / uts / uas / praktik
            $table->string('judul');
            $table->date('tanggal')->nullable();
            $table->timestamps();
        });

        Schema::create('nilais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penilaian_id')->constrained()->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained()->cascadeOnDelete();
            $table->decimal('nilai', 5, 2)->nullable();
            $table->timestamps();
            $table->unique(['penilaian_id', 'siswa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilais');
        Schema::dropIfExists('penilaians');
        Schema::dropIfExists('absensis');
        Schema::dropIfExists('pertemuans');
        Schema::dropIfExists('pengajarans');
    }
};
