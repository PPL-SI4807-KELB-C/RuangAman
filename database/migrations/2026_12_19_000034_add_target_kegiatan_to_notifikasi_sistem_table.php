<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-18: Target notifikasi sistem "Peserta Kegiatan", yaitu pengguna yang
 * terdaftar pada satu kegiatan edukasi (seminar/webinar). Tabel kegiatan
 * dan pendaftaran milik PBI-05 hanya dirujuk, tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifikasi_sistem', function (Blueprint $table) {
            $table->unsignedBigInteger('target_kegiatan_id')->nullable()->after('target_role_id');
            $table->string('target_status_peserta', 20)->nullable()->after('target_kegiatan_id');

            $table->foreign('target_kegiatan_id')->references('kegiatan_id')->on('kegiatan_edukasi')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notifikasi_sistem', function (Blueprint $table) {
            $table->dropForeign(['target_kegiatan_id']);
            $table->dropColumn(['target_kegiatan_id', 'target_status_peserta']);
        });
    }
};
