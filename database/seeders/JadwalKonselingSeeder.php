<?php

namespace Database\Seeders;

use App\Models\JadwalKonseling;
use App\Models\Konselor;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder mandiri & idempoten untuk data demo slot jadwal konseling (PBI-14).
 * Tidak dipanggil dari DatabaseSeeder agar uji PBI-13 yang menghitung slot kosong tetap konsisten.
 * Jalankan manual: php artisan db:seed --class=JadwalKonselingSeeder
 */
class JadwalKonselingSeeder extends Seeder
{
    public function run(): void
    {
        $konselorAktif = Konselor::query()
            ->aktif()
            ->orderBy('konselor_id')
            ->get();

        if ($konselorAktif->isEmpty()) {
            return;
        }

        $konselorUtama = $konselorAktif->first();
        $konselorKedua = $konselorAktif->count() > 1 ? $konselorAktif->get(1) : $konselorUtama;
        $pelapor = User::query()->where('email', 'pelapor@ruangaman.test')->first();

        $slots = [
            [
                'konselor_id' => $konselorUtama->konselor_id,
                'tanggal' => now()->addDays(2)->toDateString(),
                'waktu_mulai' => '09:00:00',
                'waktu_selesai' => '10:00:00',
                'metode' => JadwalKonseling::METODE_ONLINE,
                'lokasi_atau_tautan' => 'https://meet.ruangaman.test/konseling-pagi-1',
                'status' => JadwalKonseling::STATUS_TERSEDIA,
                'user_id' => null,
            ],
            [
                'konselor_id' => $konselorUtama->konselor_id,
                'tanggal' => now()->addDays(2)->toDateString(),
                'waktu_mulai' => '13:00:00',
                'waktu_selesai' => '14:00:00',
                'metode' => JadwalKonseling::METODE_OFFLINE,
                'lokasi_atau_tautan' => 'Ruang Pendampingan Aman Lt. 2, RuangAman Center',
                'status' => JadwalKonseling::STATUS_TERSEDIA,
                'user_id' => null,
            ],
            [
                'konselor_id' => $konselorUtama->konselor_id,
                'tanggal' => now()->addDays(3)->toDateString(),
                'waktu_mulai' => '10:00:00',
                'waktu_selesai' => '11:00:00',
                'metode' => JadwalKonseling::METODE_ONLINE,
                'lokasi_atau_tautan' => 'https://meet.ruangaman.test/konseling-siang-2',
                'status' => $pelapor ? JadwalKonseling::STATUS_DIPESAN : JadwalKonseling::STATUS_TERSEDIA,
                'user_id' => $pelapor?->user_id,
            ],
            [
                'konselor_id' => $konselorKedua->konselor_id,
                'tanggal' => now()->addDays(4)->toDateString(),
                'waktu_mulai' => '14:00:00',
                'waktu_selesai' => '15:00:00',
                'metode' => JadwalKonseling::METODE_ONLINE,
                'lokasi_atau_tautan' => 'https://meet.ruangaman.test/konseling-sore-3',
                'status' => JadwalKonseling::STATUS_TERSEDIA,
                'user_id' => null,
            ],
            [
                'konselor_id' => $konselorKedua->konselor_id,
                'tanggal' => now()->addDays(5)->toDateString(),
                'waktu_mulai' => '11:00:00',
                'waktu_selesai' => '12:00:00',
                'metode' => JadwalKonseling::METODE_OFFLINE,
                'lokasi_atau_tautan' => 'Ruang Konseling B, Gedung Layanan Terpadu',
                'status' => JadwalKonseling::STATUS_TERSEDIA,
                'user_id' => null,
            ],
        ];

        foreach ($slots as $slot) {
            $existing = JadwalKonseling::query()
                ->where('konselor_id', $slot['konselor_id'])
                ->whereDate('tanggal', $slot['tanggal'])
                ->where('waktu_mulai', $slot['waktu_mulai'])
                ->first();

            $payload = [
                'waktu_selesai' => $slot['waktu_selesai'],
                'metode' => $slot['metode'],
                'lokasi_atau_tautan' => $slot['lokasi_atau_tautan'],
                'status' => $slot['status'],
                'user_id' => $slot['user_id'],
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                JadwalKonseling::query()->create(array_merge([
                    'konselor_id' => $slot['konselor_id'],
                    'tanggal' => $slot['tanggal'],
                    'waktu_mulai' => $slot['waktu_mulai'],
                ], $payload));
            }
        }
    }
}
