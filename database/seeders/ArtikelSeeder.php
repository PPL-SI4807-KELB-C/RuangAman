<?php

namespace Database\Seeders;

use App\Models\Artikel;
use App\Models\KategoriArtikel;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ArtikelSeeder extends Seeder
{
    /**
     * Data dummy artikel edukasi KBG untuk demo, UAT, dan pengujian PBI-10.
     */
    public function run(): void
    {
        $penulis = User::query()
            ->whereHas('role', fn ($query) => $query->where('nama_role', 'Admin Kasus'))
            ->first();

        if (! $penulis) {
            return;
        }

        $kategoriMap = KategoriArtikel::query()->pluck('kategori_id', 'nama_kategori');

        $daftarArtikel = [
            [
                'judul' => 'Mengenal Layanan dan Prinsip Kerahasiaan RuangAman',
                'kategori' => 'Umum',
                'isi' => "RuangAman hadir sebagai ruang aman bagi penyintas, saksi, maupun pendamping untuk memperoleh informasi dan melaporkan kekerasan berbasis gender secara terstruktur.\n\nSeluruh laporan dapat dibuat menggunakan akun alias dan mode anonim. Informasi pribadi hanya diakses oleh petugas yang berwenang sesuai kebutuhan penanganan.\n\nJika Anda belum siap membuat laporan, Anda tetap dapat membaca materi edukasi, glosarium, atau menghubungi instansi bantuan resmi yang tersedia.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Cara Mendampingi Teman yang Mengalami Kekerasan dengan Empatik',
                'kategori' => 'Umum',
                'isi' => "Ketika seseorang memercayakan ceritanya kepada Anda, respons pertama sangat berarti. Dengarkan tanpa menyela, hindari pertanyaan yang menyudutkan, dan hargai batasan ceritanya.\n\nTawarkan dukungan praktis seperti menemani mencari informasi atau menghubungi konselor, tanpa mengambil alih keputusan yang seharusnya dibuat oleh penyintas sendiri.\n\nPastikan Anda menjaga kerahasiaan cerita tersebut dan tidak menyebarkannya tanpa persetujuan yang bersangkutan.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Mengenal Bentuk-Bentuk Kekerasan Berbasis Gender',
                'kategori' => 'Pencegahan',
                'isi' => "Kekerasan berbasis gender dapat terjadi dalam bentuk fisik, psikis, seksual, maupun ekonomi. Kekerasan tidak selalu meninggalkan tanda yang terlihat dan tidak pernah menjadi kesalahan korban.\n\nMengenali bentuk kekerasan membantu kita memahami pengalaman tanpa menghakimi. Jika Anda atau seseorang yang Anda kenal mengalaminya, pertimbangkan untuk mencari tempat aman dan menghubungi pendamping tepercaya.\n\nRuangAman bukan layanan darurat. Jika terdapat bahaya langsung, segera hubungi layanan darurat setempat.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Langkah Aman Menyimpan Bukti di Ranah Digital',
                'kategori' => 'Pencegahan',
                'isi' => "Bukti digital dapat berupa tangkapan layar, tautan, waktu kejadian, atau informasi akun. Simpan hanya jika kondisi aman dan hindari tindakan yang dapat meningkatkan risiko.\n\nGunakan perangkat yang tidak diawasi pelaku bila memungkinkan. Jangan membagikan kata sandi kepada orang yang tidak berwenang dan pertimbangkan lokasi penyimpanan cadangan yang aman.\n\nAnda tidak diwajibkan mengumpulkan semua bukti sebelum meminta bantuan. Keselamatan selalu menjadi prioritas utama.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Mengenali Tanda Awal Kekerasan Berbasis Gender Online (KBGO)',
                'kategori' => 'Pencegahan',
                'isi' => "Kekerasan berbasis gender online mencakup penguntitan digital, penyebaran konten intim tanpa persetujuan, doxing, hingga pemerasan melalui platform daring.\n\nPeriksa pengaturan privasi akun secara berkala, aktifkan autentikasi dua faktor, dan batasi informasi lokasi atau kontak pribadi yang terbuka untuk publik.\n\nBila mengalami ancaman daring, simpan tautan atau tangkapan layar seperlunya jika aman, lalu cari pendampingan dari layanan tepercaya.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Hak Korban dalam Penanganan dan Pemulihan',
                'kategori' => 'Hukum dan Hak Korban',
                'isi' => "Korban memiliki hak atas penanganan, perlindungan, dan pemulihan sesuai ketentuan yang berlaku. Informasi korban perlu diperlakukan secara rahasia dan hanya dibagikan sesuai kebutuhan penanganan.\n\nPendampingan dapat mencakup dukungan psikologis, medis, hukum, dan rujukan layanan sosial. Setiap orang berhak memperoleh penjelasan mengenai pilihan yang tersedia tanpa dipaksa mengambil keputusan tertentu.\n\nKonten ini merupakan informasi umum dan tidak menggantikan nasihat dari pendamping hukum profesional.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Mengenal Alur Pendampingan dan Rujukan Layanan Bantuan',
                'kategori' => 'Hukum dan Hak Korban',
                'isi' => "Setelah laporan diterima, petugas akan melakukan verifikasi awal untuk memahami tingkat urgensi dan kebutuhan pendampingan pelapor.\n\nPelapor berhak mengetahui perkembangan status penanganannya, memilih layanan konseling yang sesuai, serta memperoleh rujukan ke lembaga bantuan hukum atau medis bila diperlukan.\n\nSetiap langkah dijalankan dengan memperhatikan persetujuan dan kenyamanan penyintas.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Pertolongan Pertama Psikologis untuk Pendamping',
                'kategori' => 'Kesehatan Mental',
                'isi' => "Ketika seseorang menceritakan pengalaman kekerasannya, dengarkan dengan tenang dan tanpa menyalahkan. Ungkapkan bahwa Anda memercayai pengalamannya dan bahwa kekerasan tersebut bukan kesalahannya.\n\nTanyakan apa yang ia butuhkan, bukan memaksakan tindakan. Jaga kerahasiaan informasi dan bantu menemukan layanan profesional jika ia menginginkannya.\n\nPendamping juga perlu menjaga batas diri dan mencari dukungan. Memberi perhatian tidak berarti harus menangani seluruh situasi seorang diri.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Teknik Grounding Sederhana Saat Menghadapi Kecemasan Akut',
                'kategori' => 'Kesehatan Mental',
                'isi' => "Saat ingatan traumatis memicu rasa panik atau sesak, teknik grounding dapat membantu mengembalikan fokus pada situasi aman saat ini.\n\nCobalah menarik napas perlahan, sadari lima benda yang dapat dilihat, empat hal yang dapat disentuh, dan tiga suara di sekitar Anda.\n\nTeknik ini bersifat pertolongan awal dan dapat dikombinasikan dengan sesi konseling profesional bersama psikolog atau konselor terlatih.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Menyusun Rencana Keselamatan Pribadi',
                'kategori' => 'Pemulihan',
                'isi' => "Rencana keselamatan dapat dimulai dari mengenali tempat aman, orang tepercaya, dan cara menghubungi layanan bantuan. Siapkan hanya hal yang realistis serta sesuai dengan kondisi Anda.\n\nPertimbangkan keamanan perangkat dan riwayat penelusuran. Gunakan tombol Keluar Cepat ketika diperlukan, tetapi ingat bahwa fitur tersebut tidak menghapus riwayat peramban.\n\nTidak ada rencana yang berlaku untuk semua orang. Pendamping profesional dapat membantu menyusun pilihan yang lebih aman sesuai kebutuhan.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Membangun Rutinitas Aman Selama Masa Pemulihan',
                'kategori' => 'Pemulihan',
                'isi' => "Pemulihan berjalan dengan ritme yang berbeda bagi setiap penyintas. Memulai dari langkah kecil seperti menjaga pola tidur, makan teratur, dan membatasi paparan pemicu dapat membantu memulihkan rasa kendali.\n\nJangan ragu meminta jeda ketika merasa lelah atau kewalahan. Anda berhak menentukan kecepatan proses pemulihan Anda sendiri.\n\nKomunitas pendukung serta konselor pendamping dapat menjadi bagian dari jaringan aman selama proses ini.",
                'status_publikasi' => Artikel::STATUS_PUBLISHED,
            ],
            [
                'judul' => 'Memahami Dukungan dalam Proses Pemulihan',
                'kategori' => 'Pemulihan',
                'isi' => "Draf ini membahas pilihan dukungan sosial, psikologis, dan komunitas dalam proses pemulihan. Materi masih ditinjau sebelum dipublikasikan.",
                'status_publikasi' => Artikel::STATUS_DRAFT,
            ],
        ];

        foreach ($daftarArtikel as $data) {
            $kategoriId = $kategoriMap[$data['kategori']] ?? null;

            if (! $kategoriId) {
                continue;
            }

            unset($data['kategori']);

            Artikel::query()->updateOrCreate(
                ['slug' => Str::slug($data['judul'])],
                array_merge($data, [
                    'kategori_id' => $kategoriId,
                    'penulis_id' => $penulis->user_id,
                ])
            );
        }
    }
}
