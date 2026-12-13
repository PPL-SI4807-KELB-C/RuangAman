<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-18: Notifikasi sistem manual yang dibuat Admin Kasus.
 *
 * Satu baris `notifikasi_sistem` adalah satu kiriman (target 1 user, 1 role,
 * atau semua user). Saat dikirim, salinannya dibuat per penerima di tabel
 * `notifikasi` (milik PBI-18) yang menunjuk balik lewat `notifikasi_sistem_id`,
 * sehingga menghapus kiriman menarik notifikasi dari semua penerima.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_sistem', function (Blueprint $table) {
            $table->bigIncrements('notifikasi_sistem_id');
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->string('judul', 150);
            $table->text('pesan');
            $table->string('target', 20);
            $table->unsignedBigInteger('target_user_id')->nullable();
            $table->unsignedBigInteger('target_role_id')->nullable();
            $table->string('status', 20)->default('terjadwal');
            $table->timestamp('jadwal_kirim')->nullable();
            $table->timestamp('terkirim_at')->nullable();
            $table->unsignedInteger('jumlah_penerima')->default(0);
            $table->timestamps();

            $table->foreign('dibuat_oleh')->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('target_user_id')->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('target_role_id')->references('role_id')->on('roles')->nullOnDelete();
            $table->index(['status', 'jadwal_kirim']);
        });

        Schema::table('notifikasi', function (Blueprint $table) {
            $table->unsignedBigInteger('notifikasi_sistem_id')->nullable()->after('user_id');

            $table->foreign('notifikasi_sistem_id')
                ->references('notifikasi_sistem_id')
                ->on('notifikasi_sistem')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notifikasi', function (Blueprint $table) {
            $table->dropForeign(['notifikasi_sistem_id']);
            $table->dropColumn('notifikasi_sistem_id');
        });

        Schema::dropIfExists('notifikasi_sistem');
    }
};
