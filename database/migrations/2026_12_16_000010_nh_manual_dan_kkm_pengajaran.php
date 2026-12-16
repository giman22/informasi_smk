<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Nilai harian manual dari guru + KKM per mapel-kelas yang diatur guru.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nilai_rapors', function (Blueprint $table) {
            $table->decimal('nh', 5, 2)->nullable()->after('siswa_id');
        });
        Schema::table('pengajarans', function (Blueprint $table) {
            $table->unsignedTinyInteger('kkm')->nullable();   // null = KKM mapel
        });
    }

    public function down(): void
    {
        Schema::table('nilai_rapors', fn (Blueprint $t) => $t->dropColumn('nh'));
        Schema::table('pengajarans', fn (Blueprint $t) => $t->dropColumn('kkm'));
    }
};
