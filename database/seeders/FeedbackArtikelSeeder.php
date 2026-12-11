<?php

namespace Database\Seeders;

use App\Models\Artikel;
use App\Models\FeedbackArtikel;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder mandiri & idempoten untuk data demo feedback artikel (PBI-12).
 * Tidak dipanggil dari DatabaseSeeder agar feature test yang menghitung
 * tabel feedback kosong tetap konsisten.
 * Jalankan manual untuk demo/UAT: php artisan db:seed --class=FeedbackArtikelSeeder
 */
class FeedbackArtikelSeeder extends Seeder
{
    public function run(): void
    {
        $rolePelapor = Role::query()->where('nama_role', 'Pelapor')->first();

        if (! $rolePelapor) {
            return;
        }

        $pelaporUtama = User::query()->where('email', 'pelapor@ruangaman.test')->first();
        $pelaporKedua = User::query()->updateOrCreate(
            ['email' => 'senja.pelapor@ruangaman.test'],
            [
                'role_id' => $rolePelapor->role_id,
                'nama_tampilan' => 'Senja Tenang',
                'password_hash' => 'password',
                'status' => 'aktif',
            ]
        );
        $pelaporKetiga = User::query()->updateOrCreate(
            ['email' => 'embun.pelapor@ruangaman.test'],
            [
                'role_id' => $rolePelapor->role_id,
                'nama_tampilan' => 'Embun Pagi',
                'password_hash' => 'password',
                'status' => 'aktif',
            ]
        );

        foreach ([$pelaporKedua, $pelaporKetiga] as $pelapor) {
            DB::table('profil_pelapor')->updateOrInsert(
                ['user_id' => $pelapor->user_id],
                [
                    'alias' => $pelapor->nama_tampilan,
                    'kontak_opsional' => null,
                    'preferensi_anonim' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $artikelBySlug = Artikel::query()
            ->terpublikasi()
            ->get()
            ->keyBy('slug');

        if ($artikelBySlug->isEmpty()) {
            return;
        }

        $pengirimUtama = $pelaporUtama ?? $pelaporKedua;
        $artikelFallback = $artikelBySlug->first();

        $daftarFeedback = [
            [
                'slug' => 'mengenal-bentuk-bentuk-kekerasan-berbasis-gender',
                'user' => $pengirimUtama,
                'isi_feedback' => 'Penjelasannya sangat empatik dan tidak menghakimi. Bagian tentang kekerasan psikis membantu saya lebih memahami situasi yang dialami.',
                'status_moderasi' => FeedbackArtikel::STATUS_DISETUJUI,
            ],
            [
                'slug' => 'mengenal-bentuk-bentuk-kekerasan-berbasis-gender',
                'user' => $pelaporKedua,
                'isi_feedback' => 'Bahasa yang digunakan mudah dipahami oleh masyarakat awam dan memberi pengingat penting soal keselamatan.',
                'status_moderasi' => FeedbackArtikel::STATUS_DISETUJUI,
            ],
            [
                'slug' => 'langkah-aman-menyimpan-bukti-di-ranah-digital',
                'user' => $pelaporKetiga,
                'isi_feedback' => 'Tips memprioritaskan keselamatan sebelum mengumpulkan bukti sangat menenangkan dan realistis.',
                'status_moderasi' => FeedbackArtikel::STATUS_DISETUJUI,
            ],
            [
                'slug' => 'hak-korban-dalam-penanganan-dan-pemulihan',
                'user' => $pengirimUtama,
                'isi_feedback' => 'Apakah tersedia versi ringkas yang dapat diunduh untuk dibagikan ke komunitas kampus?',
                'status_moderasi' => FeedbackArtikel::STATUS_PENDING,
            ],
            [
                'slug' => 'pertolongan-pertama-psikologis-untuk-pendamping',
                'user' => $pelaporKedua,
                'isi_feedback' => 'Sangat bermanfaat untuk teman atau keluarga yang baru pertama kali mendampingi penyintas.',
                'status_moderasi' => FeedbackArtikel::STATUS_PENDING,
            ],
            [
                'slug' => 'menyusun-rencana-keselamatan-pribadi',
                'user' => $pelaporKetiga,
                'isi_feedback' => 'Pengingat mengenai tombol Keluar Cepat dan riwayat peramban sangat membantu.',
                'status_moderasi' => FeedbackArtikel::STATUS_DISETUJUI,
            ],
            [
                'slug' => 'mengenal-layanan-dan-prinsip-kerahasiaan-ruangaman',
                'user' => $pengirimUtama,
                'isi_feedback' => 'Tanggapan contoh yang ditolak karena hanya berisi karakter tidak bermakna atau tidak relevan.',
                'status_moderasi' => FeedbackArtikel::STATUS_DITOLAK,
            ],
        ];

        foreach ($daftarFeedback as $item) {
            $artikel = $artikelBySlug->get($item['slug']) ?? $artikelFallback;

            FeedbackArtikel::query()->updateOrCreate(
                [
                    'artikel_id' => $artikel->artikel_id,
                    'user_id' => $item['user']->user_id,
                    'isi_feedback' => $item['isi_feedback'],
                ],
                [
                    'status_moderasi' => $item['status_moderasi'],
                ]
            );
        }
    }
}
