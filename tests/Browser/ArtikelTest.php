<?php

namespace Tests\Browser;

use App\Models\KategoriArtikel;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) untuk PBI-10 (Manajemen Artikel Edukasi).
 * Partisi pengujian mengikuti UAT Test Cases (UAT-043 dan UAT-044):
 *  - UAT-043: Admin Kasus melakukan CRUD artikel edukasi ("Langkah aman melapor"):
 *    buka /admin/artikel, tambah artikel, ubah artikel, lalu hapus artikel.
 *  - UAT-044: Pengguna publik mengakses /artikel, mencari dengan kata kunci "aman",
 *    dan memfilter berdasarkan kategori; hanya artikel terbit yang cocok ditampilkan.
 * Data uji memakai akun dan seeder dari DatabaseSeeder (SQLite khusus Dusk).
 */
class ArtikelTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Jalankan DatabaseSeeder setelah migrasi agar akun dan data artikel uji tersedia. */
    protected $seed = true;

    public function test_uat_043_admin_crud_artikel_edukasi(): void
    {
        $admin = User::query()
            ->where('email', 'admin@ruangaman.test')
            ->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin) {
            // 1. Buka /admin/artikel
            $browser->loginAs($admin)
                ->visit('/admin/artikel')
                ->assertSee('Manajemen Artikel Edukasi');

            // 2. Tambah artikel
            $browser->clickLink('Tambah Artikel')
                ->waitForLocation('/admin/artikel/create')
                ->type('judul', 'Langkah aman melapor')
                ->select('status_publikasi', 'published')
                ->type('isi', 'Panduan langkah aman melapor kekerasan berbasis gender melalui RuangAman.')
                ->press('Simpan Artikel')
                ->waitForText('Artikel "Langkah aman melapor" berhasil ditambahkan.')
                ->assertSee('Langkah aman melapor')
                ->screenshot('uat043_pbi10_tambah');

            // 3. Ubah
            $browser->clickLink('Ubah Artikel')
                ->waitForText('Ubah Artikel Edukasi')
                ->clear('judul')
                ->type('judul', 'Langkah aman melapor (Diperbarui)')
                ->clear('isi')
                ->type('isi', 'Panduan langkah aman melapor yang telah diperbarui untuk penyintas.')
                ->press('Simpan Perubahan')
                ->waitForText('Artikel "Langkah aman melapor (Diperbarui)" berhasil diperbarui.')
                ->assertSee('Langkah aman melapor (Diperbarui)')
                ->screenshot('uat043_pbi10_ubah');

            // 4. Hapus
            $browser->press('Hapus')
                ->waitForText('Ya, Hapus Artikel')
                ->press('Ya, Hapus Artikel')
                ->waitForLocation('/admin/artikel')
                ->waitForText('Artikel "Langkah aman melapor (Diperbarui)" berhasil dihapus.')
                ->within('tbody', function (Browser $table) {
                    $table->assertDontSee('Langkah aman melapor (Diperbarui)');
                })
                ->screenshot('uat043_pbi10_hapus');
        });
    }

    public function test_uat_044_daftar_pencarian_dan_filter_kategori_artikel_publik(): void
    {
        $kategoriPencegahan = KategoriArtikel::query()
            ->where('nama_kategori', 'Pencegahan')
            ->firstOrFail();

        $this->browse(function (Browser $browser) use ($kategoriPencegahan) {
            // Pastikan sesi sebagai pengguna publik (belum login)
            $browser->logout();

            // 1. Buka /artikel
            $browser->visit('/artikel')
                ->assertSee('Langkah Aman Menyimpan Bukti di Ranah Digital')
                ->assertDontSee('Memahami Dukungan dalam Proses Pemulihan');

            // 2. Cari kata kunci "aman"
            $browser->type('search', 'aman')
                ->press('Cari')
                ->waitUntil("new URLSearchParams(window.location.search).get('search') === 'aman'")
                ->assertSee('Langkah Aman Menyimpan Bukti di Ranah Digital')
                ->assertSee('Membangun Rutinitas Aman Selama Masa Pemulihan')
                ->assertDontSee('Hak Korban dalam Penanganan dan Pemulihan')
                ->assertDontSee('Memahami Dukungan dalam Proses Pemulihan')
                ->screenshot('uat044_pbi10_pencarian');

            // 3. Pilih kategori
            $kategoriId = (string) $kategoriPencegahan->kategori_id;

            $browser->select('kategori_id', $kategoriId)
                ->press('Cari')
                ->waitUntil("new URLSearchParams(window.location.search).get('kategori_id') === '{$kategoriId}'")
                ->assertSee('Langkah Aman Menyimpan Bukti di Ranah Digital')
                ->assertDontSee('Membangun Rutinitas Aman Selama Masa Pemulihan')
                ->assertDontSee('Hak Korban dalam Penanganan dan Pemulihan')
                ->assertDontSee('Memahami Dukungan dalam Proses Pemulihan')
                ->screenshot('uat044_pbi10_filter_kategori');
        });
    }
}
