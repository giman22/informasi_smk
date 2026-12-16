<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pembagian mengajar yang dibuat otomatis dari CBT boleh belum punya guru.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajarans', function (Blueprint $table) {
            $table->foreignId('guru_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengajarans', function (Blueprint $table) {
            $table->foreignId('guru_id')->nullable(false)->change();
        });
    }
};
