<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturans', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 100)->unique();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });

        Schema::table('penilaians', function (Blueprint $table) {
            // Penanda penilaian hasil sinkron dari CBT (Moodle), agar sinkron ulang memperbarui, bukan menggandakan.
            $table->string('ref', 120)->nullable()->unique()->after('tanggal');
        });
    }

    public function down(): void
    {
        Schema::table('penilaians', function (Blueprint $table) {
            $table->dropUnique(['ref']);
            $table->dropColumn('ref');
        });
        Schema::dropIfExists('pengaturans');
    }
};
