<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UAT-021 (PBI-17): pelapor bisa menghapus akunnya tanpa menghapus laporan.
 *
 * laporan_kasus.user_id dan log_penanganan.user_id dibuat nullable dengan
 * nullOnDelete. Saat akun pelapor dihapus, laporan dan log pesannya tetap ada
 * tanpa pemilik (anonim), bukan ikut terhapus atau menghalangi penghapusan.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private array $tabel = ['laporan_kasus', 'log_penanganan'];

    public function up(): void
    {
        foreach ($this->tabel as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });

            Schema::table($tabel, function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
                $table->foreign('user_id')->references('user_id')->on('users')->nullOnDelete();
            });
        }
    }

    /**
     * Rollback gagal bila sudah ada baris tanpa pemilik (akun pelapor yang dihapus).
     */
    public function down(): void
    {
        foreach ($this->tabel as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });

            Schema::table($tabel, function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable(false)->change();
                $table->foreign('user_id')->references('user_id')->on('users')->restrictOnDelete();
            });
        }
    }
};
