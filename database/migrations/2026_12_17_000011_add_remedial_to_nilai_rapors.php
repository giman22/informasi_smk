<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Nilai remedial (perbaikan) untuk siswa yang nilai akhirnya di bawah KKM.
// Hanya menambah kolom nullable: aman untuk data yang sudah ada.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('nilai_rapors', 'remedial')) {
            Schema::table('nilai_rapors', function (Blueprint $table) {
                $table->decimal('remedial', 5, 2)->nullable()->after('uas_keterampilan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('nilai_rapors', 'remedial')) {
            Schema::table('nilai_rapors', fn (Blueprint $t) => $t->dropColumn('remedial'));
        }
    }
};
