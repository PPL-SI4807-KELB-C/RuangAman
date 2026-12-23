<?php

namespace Tests\Browser;

use App\Models\KategoriArtikel;
use App\Models\User;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) untuk PBI-11 (Manajemen Kategori Artikel).
 * Partisi pengujian mengikuti UAT Test Cases (UAT-045):
 *  - UAT-045: Admin Kasus membuka /admin/kategori-artikel, menambah kategori baru,
 *    mengubah kategori, menghapus kategori tidak terpakai, serta memverifikasi
 *    bahwa kategori "Pemulihan" yang masih dipakai artikel tidak dapat dihapus.
 * Data uji memakai akun dan seeder dari DatabaseSeeder (SQLite khusus Dusk).
 */
class KategoriArtikelTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Jalankan DatabaseSeeder setelah migrasi agar akun dan kategori/artikel uji tersedia. */
    protected $seed = true;

    public function test_uat_045_admin_crud_kategori_artikel(): void
    {
        $admin = User::query()
            ->where('email', 'admin@ruangaman.test')
            ->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin) {
            // 1. Buka /admin/kategori-artikel
            $browser->loginAs($admin)
                ->visit('/admin/kategori-artikel')
                ->assertSee('Manajemen Kategori Artikel')
                ->assertSee('Pemulihan');

            // 2. Tambah kategori
            $browser->clickLink('Tambah Kategori')
                ->waitForLocation('/admin/kategori-artikel/create')
                ->type('nama_kategori', 'Pemulihan Lanjutan')
                ->type('deskripsi', 'Kategori uji UAT-045 untuk materi pemulihan lanjutan.')
                ->press('Simpan Kategori')
                ->waitForLocation('/admin/kategori-artikel')
                ->waitForText('Kategori "Pemulihan Lanjutan" berhasil ditambahkan.')
                ->assertSee('Pemulihan Lanjutan')
                ->screenshot('uat045_pbi11_tambah');

            // 3. Ubah kategori
            $kategoriBaru = KategoriArtikel::query()
                ->where('nama_kategori', 'Pemulihan Lanjutan')
                ->firstOrFail();

            $browser->visit('/admin/kategori-artikel/'.$kategoriBaru->kategori_id.'/edit')
                ->waitForText('Ubah Kategori: Pemulihan Lanjutan')
                ->clear('nama_kategori')
                ->type('nama_kategori', 'Pemulihan Pascatrauma')
                ->clear('deskripsi')
                ->type('deskripsi', 'Deskripsi kategori Pemulihan Pascatrauma setelah diubah.')
                ->press('Simpan Perubahan')
                ->waitForLocation('/admin/kategori-artikel')
                ->waitForText('Kategori "Pemulihan Pascatrauma" berhasil diperbarui.')
                ->assertSee('Pemulihan Pascatrauma')
                ->screenshot('uat045_pbi11_ubah');

            // 4a. Hapus kategori tidak terpakai (verifikasi CRUD berjalan)
            $browser->driver->findElement(
                WebDriverBy::xpath("//tbody/tr[.//span[normalize-space()='Pemulihan Pascatrauma']]//button[normalize-space()='Hapus']")
            )->click();

            $browser->waitForText('Ya, Hapus')
                ->press('Ya, Hapus')
                ->waitForLocation('/admin/kategori-artikel')
                ->waitForText('Kategori "Pemulihan Pascatrauma" berhasil dihapus.')
                ->within('tbody', function (Browser $table) {
                    $table->assertDontSee('Pemulihan Pascatrauma');
                });

            // 4b. Cek kategori "Pemulihan" yang masih dipakai artikel tidak bisa dihapus
            $rowPemulihan = $browser->driver->findElement(
                WebDriverBy::xpath("//tbody/tr[.//span[normalize-space()='Pemulihan']]")
            );
            $tombolHapusAktif = $rowPemulihan->findElements(
                WebDriverBy::xpath(".//button[normalize-space()='Hapus']")
            );
            $labelHapusNonaktif = $rowPemulihan->findElements(
                WebDriverBy::xpath(".//span[@title='Masih dipakai artikel' and normalize-space()='Hapus']")
            );

            $this->assertCount(0, $tombolHapusAktif, 'Kategori "Pemulihan" yang masih dipakai artikel tidak boleh punya tombol Hapus aktif.');
            $this->assertCount(1, $labelHapusNonaktif, 'Kategori "Pemulihan" harus menampilkan status Hapus nonaktif ("Masih dipakai artikel").');
            $browser->assertSee('Pemulihan')
                ->screenshot('uat045_pbi11_hapus_dan_proteksi');
        });
    }
}
