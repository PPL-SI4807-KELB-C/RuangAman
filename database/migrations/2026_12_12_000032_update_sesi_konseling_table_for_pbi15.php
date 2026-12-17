<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesi_konseling', function (Blueprint $table) {
            $table->unsignedBigInteger('laporan_id')->nullable()->after('sesi_id');
            $table->unsignedBigInteger('konselor_id')->nullable()->after('laporan_id');
            $table->index('jadwal_id');
            $table->dropUnique(['jadwal_id']);
            $table->unsignedBigInteger('jadwal_id')->nullable()->change();
            $table->softDeletes();

            $table->foreign('laporan_id')->references('laporan_id')->on('laporan_kasus')->cascadeOnDelete();
            $table->foreign('konselor_id')->references('konselor_id')->on('konselor')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sesi_konseling', function (Blueprint $table) {
            $table->dropForeign(['laporan_id']);
            $table->dropForeign(['konselor_id']);
            $table->unique('jadwal_id');
            $table->dropIndex(['jadwal_id']);
            $table->dropSoftDeletes();
            $table->dropColumn(['laporan_id', 'konselor_id']);
        });
    }
};
