<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Kunci nilai hasil sinkron CBT, dan simpan nilai asli CBT agar perubahan guru tidak tertimpa sinkron ulang.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penilaians', function (Blueprint $table) {
            $table->boolean('terkunci')->default(false)->after('ref');
        });
        Schema::table('nilais', function (Blueprint $table) {
            $table->decimal('nilai_cbt', 5, 2)->nullable()->after('nilai');
        });

        // Penilaian CBT yang sudah ada: kunci, dan anggap nilai sekarang sebagai nilai asli CBT.
        DB::table('penilaians')->whereNotNull('ref')->update(['terkunci' => true]);
        DB::table('nilais')
            ->whereIn('penilaian_id', DB::table('penilaians')->whereNotNull('ref')->select('id'))
            ->update(['nilai_cbt' => DB::raw('nilai')]);
    }

    public function down(): void
    {
        Schema::table('nilais', function (Blueprint $table) {
            $table->dropColumn('nilai_cbt');
        });
        Schema::table('penilaians', function (Blueprint $table) {
            $table->dropColumn('terkunci');
        });
    }
};
