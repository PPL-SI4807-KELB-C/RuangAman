<?php

namespace Database\Seeders;

use App\Models\KategoriArtikel;
use Illuminate\Database\Seeder;

class KategoriArtikelSeeder extends Seeder
{
    /**
     * Data kategori artikel edukasi KBG untuk PBI-11.
     */
    public function run(): void
    {
        $daftarKategori = [
            [
                'nama_kategori' => KategoriArtikel::NAMA_DEFAULT,
                'deskripsi' => 'Kategori bawaan untuk artikel edukasi umum serta panduan dasar penggunaan layanan RuangAman.',
            ],
            [
                'nama_kategori' => 'Pencegahan',
                'deskripsi' => 'Materi pengenalan tanda awal kekerasan berbasis gender, keamanan digital, dan langkah pencegahan di lingkungan sekitar.',
            ],
            [
                'nama_kategori' => 'Pemulihan',
                'deskripsi' => 'Panduan penyusunan rencana keselamatan pribadi, pemulihan pascatrauma, dan penguatan dukungan sosial bagi penyintas.',
            ],
            [
                'nama_kategori' => 'Hukum dan Hak Korban',
                'deskripsi' => 'Informasi mengenai hak korban atas perlindungan, kerahasiaan data, pendampingan hukum, serta mekanisme pelaporan.',
            ],
            [
                'nama_kategori' => 'Kesehatan Mental',
                'deskripsi' => 'Edukasi kesehatan psikologis, pertolongan pertama psikologis, dan pengelolaan stres bagi penyintas maupun pendamping.',
            ],
        ];

        foreach ($daftarKategori as $kategori) {
            KategoriArtikel::query()->updateOrCreate(
                ['nama_kategori' => $kategori['nama_kategori']],
                ['deskripsi' => $kategori['deskripsi']]
            );
        }
    }
}
