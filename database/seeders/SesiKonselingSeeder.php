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
        $jadwal = DB::table('jadwal_konseling')
            ->orderBy('jadwal_id')
            ->first();

        if (! $jadwal) {
            return;
        }

        SesiKonseling::query()->updateOrCreate(
            ['jadwal_id' => $jadwal->jadwal_id],
            [
                'catatan' => 'Penyintas menyampaikan kronologi secara bertahap dalam suasana aman dan kondusif. Dilakukan stabilisasi emosi awal serta pemetaan kebutuhan pendampingan.',
                'hasil' => 'Direkomendasikan sesi konseling lanjutan pekan depan dan rujukan konsultasi hukum melalui direktori instansi bantuan RuangAman.',
            ]
        );
    }
}
