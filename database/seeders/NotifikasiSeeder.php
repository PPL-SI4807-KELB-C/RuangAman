<?php

namespace Database\Seeders;

use App\Models\NotifikasiSistem;
use App\Models\Role;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Database\Seeder;

/**
 * PBI-18: Data demo notifikasi sistem (terkirim & terjadwal) agar modul dapat
 * didemonstrasikan tanpa menunggu modul lain selesai. Aman dijalankan ulang.
 */
class NotifikasiSeeder extends Seeder
{
    public function run(NotifikasiService $notifikasiService): void
    {
        $admin = User::query()->where('email', 'admin@ruangaman.test')->first();
        $rolePelapor = Role::query()->where('nama_role', 'Pelapor')->value('role_id');

        $contoh = [
            [
                'judul' => 'Selamat datang di RuangAman',
                'pesan' => 'Terima kasih telah bergabung. Notifikasi penting terkait layanan akan muncul di sini.',
                'target' => NotifikasiSistem::TARGET_SEMUA,
                'target_role_id' => null,
                'jadwal_kirim' => null,
            ],
            [
                'judul' => 'Webinar edukasi bulan ini telah dibuka',
                'pesan' => 'Pendaftaran webinar edukasi pencegahan KBG sudah dibuka. Cek menu Kegiatan Edukasi.',
                'target' => NotifikasiSistem::TARGET_ROLE,
                'target_role_id' => $rolePelapor,
                'jadwal_kirim' => null,
            ],
            [
                'judul' => 'Pemeliharaan sistem terjadwal',
                'pesan' => 'RuangAman akan menjalani pemeliharaan singkat. Layanan mungkin tidak dapat diakses sementara.',
                'target' => NotifikasiSistem::TARGET_SEMUA,
                'target_role_id' => null,
                'jadwal_kirim' => now()->addDays(3)->setTime(22, 0),
            ],
        ];

        foreach ($contoh as $data) {
            if (NotifikasiSistem::query()->where('judul', $data['judul'])->exists()) {
                continue;
            }

            $terjadwal = $data['jadwal_kirim'] !== null;

            // Saat pengujian, kiriman langsung dilewati agar tabel notifikasi
            // tetap kosong untuk asersi PBI lain (mis. PBI-03).
            if (! $terjadwal && app()->runningUnitTests()) {
                continue;
            }

            $kiriman = NotifikasiSistem::query()->create($data + [
                'dibuat_oleh' => $admin?->user_id,
                'target_user_id' => null,
                'status' => NotifikasiSistem::STATUS_TERJADWAL,
            ]);

            if (! $terjadwal) {
                $notifikasiService->kirimNotifikasiSistem($kiriman);
            }
        }
    }
}
