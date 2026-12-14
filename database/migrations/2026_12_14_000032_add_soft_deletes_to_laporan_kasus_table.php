<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UAT-017 (PBI-16): laporan yang ditarik pelapor dihapus lunak, bukan permanen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kasus', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kasus', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
