<?php

namespace Database\Seeders;

use App\Models\SesiKonseling;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder mandiri & idempoten untuk data demo catatan sesi konseling (PBI-15).
 * Jalankan manual: php artisan db:seed --class=SesiKonselingSeeder
 */
class SesiKonselingSeeder extends Seeder
{
    public function run(): void
    {
        $laporan = DB::table('laporan_kasus')->orderBy('laporan_id')->first();
        $konselor = DB::table('konselor')->orderBy('konselor_id')->first();

        if (! $laporan || ! $konselor) {
            return;
        }

        $jadwal = DB::table('jadwal_konseling')
            ->where('konselor_id', $konselor->konselor_id)
            ->where('status', 'dipesan')
            ->whereDate('tanggal', '<=', now()->toDateString())
            ->orderBy('jadwal_id')
            ->first();

        SesiKonseling::query()->updateOrCreate(
            [
                'laporan_id' => $laporan->laporan_id,
                'konselor_id' => $konselor->konselor_id,
                'jadwal_id' => $jadwal?->jadwal_id,
            ],
            [
                'catatan' => 'Penyintas menyampaikan kronologi secara bertahap dalam suasana aman dan kondusif. Dilakukan stabilisasi emosi awal serta pemetaan kebutuhan pendampingan.',
                'hasil' => 'Direkomendasikan sesi konseling lanjutan pekan depan dan rujukan konsultasi hukum melalui direktori instansi bantuan RuangAman.',
            ]
        );
    }
}
