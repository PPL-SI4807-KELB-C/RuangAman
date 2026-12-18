<?php

namespace Tests\Browser;

use App\Models\Faq;
use App\Models\InstansiBantuan;
use App\Models\KontakBantuan;
use App\Models\LayananBantuan;
use App\Models\User;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Cross testing PIC Niky terhadap PBI-07, PBI-08, dan PBI-09 milik Haqi (PKBC-15, PKBC-16, PKBC-17).
 * Partisi pengujian mengikuti tab UAT Test Cases (UAT-048 s.d. UAT-055):
 *  - UAT-048: Admin Kasus CRUD instansi bantuan ("UPTD PPA Kota Bandung") di /admin/instansi.
 *  - UAT-049: Pengguna publik membuka direktori /instansi-bantuan dan detail instansi aktif dari seeder.
 *  - UAT-050: Admin Kasus CRUD layanan bantuan ("Pendampingan hukum") di /admin/instansi/{id}/layanan.
 *  - UAT-051: Admin Kasus membuka detail layanan dari seeder di /admin/instansi/{id}/layanan/{id}.
 *  - UAT-052: Admin Kasus CRUD kontak bantuan ("Hotline 129 SAPA") di /admin/instansi/{id}/kontak.
 *  - UAT-053: Admin Kasus membuka detail kontak dari seeder di /admin/instansi/{id}/kontak/{id}.
 *  - UAT-054: Admin Kasus CRUD FAQ ("Apakah identitas saya aman?") di /admin/faq.
 *  - UAT-055: Pengguna publik membuka /pusat-bantuan dan mencari kata kunci "identitas".
 * Data uji memakai DatabaseSeeder pada database SQLite terpisah khusus Dusk.
 */
class PusatBantuanTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Jalankan DatabaseSeeder setelah migrasi agar akun dan data awal tersedia. */
    protected $seed = true;

    private function admin(): User
    {
        return User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();
    }

    public function test_uat_048_admin_crud_instansi_bantuan(): void
    {
        $admin = $this->admin();

        $this->browse(function (Browser $browser) use ($admin) {
            // 1. Buka /admin/instansi
            $browser->loginAs($admin)
                ->visit('/admin/instansi')
                ->assertSee('Manajemen instansi bantuan');

            // 2. Tambah instansi "UPTD PPA Kota Bandung"
            $browser->click('a[href$="/instansi/create"]')
                ->waitForText('Tambah instansi bantuan')
                ->type('nama_instansi', 'UPTD PPA Kota Bandung')
                ->type('alamat', 'Jl. Seram No. 2, Kota Bandung, Jawa Barat')
                ->type('deskripsi', 'Unit Pelaksana Teknis Daerah Perlindungan Perempuan dan Anak Kota Bandung.')
                ->press('Simpan instansi')
                ->waitForText('Instansi bantuan berhasil ditambahkan.')
                ->assertSee('UPTD PPA Kota Bandung')
                ->screenshot('uat048_instansi_tambah');

            $instansi = InstansiBantuan::query()
                ->where('nama_instansi', 'UPTD PPA Kota Bandung')
                ->firstOrFail();

            // 3. Ubah instansi
            $browser->click('a[href$="/instansi/'.$instansi->instansi_id.'/edit"]')
                ->waitForText('Ubah instansi bantuan')
                ->clear('nama_instansi')
                ->type('nama_instansi', 'UPTD PPA Kota Bandung (Diperbarui)')
                ->press('Simpan perubahan')
                ->waitForText('Instansi bantuan berhasil diperbarui.')
                ->assertSee('UPTD PPA Kota Bandung (Diperbarui)')
                ->screenshot('uat048_instansi_ubah');

            // 4. Hapus instansi
            $browser->driver->findElement(
                WebDriverBy::xpath("//tbody/tr[.//a[normalize-space()='UPTD PPA Kota Bandung (Diperbarui)']]//button[normalize-space()='Hapus']")
            )->click();

            $browser->waitForText('Ya, hapus instansi')
                ->press('Ya, hapus instansi')
                ->waitForText('Instansi bantuan berhasil dihapus.')
                ->within('tbody', function (Browser $table) {
                    $table->assertDontSee('UPTD PPA Kota Bandung (Diperbarui)');
                })
                ->screenshot('uat048_instansi_hapus');

            $this->assertDatabaseMissing('instansi_bantuan', [
                'instansi_id' => $instansi->instansi_id,
            ]);
        });
    }

    public function test_uat_049_direktori_instansi_publik(): void
    {
        $instansiAktif = InstansiBantuan::query()
            ->where('nama_instansi', 'Pusat Bantuan Harmoni')
            ->where('status', 'aktif')
            ->firstOrFail();

        $this->browse(function (Browser $browser) use ($instansiAktif) {
            // 1. Buka /instansi-bantuan sebagai Publik
            $browser->logout()
                ->visit('/instansi-bantuan')
                ->assertSee('Temukan pilihan bantuan Anda.')
                ->assertSee($instansiAktif->nama_instansi)
                ->screenshot('uat049_direktori_instansi_publik');

            // 2. Buka detail instansi
            $browser->clickLink($instansiAktif->nama_instansi)
                ->waitForLocation('/instansi-bantuan/'.$instansiAktif->instansi_id)
                ->assertSee($instansiAktif->nama_instansi)
                ->assertSee($instansiAktif->alamat)
                ->assertSee('Layanan yang tersedia')
                ->assertSee('Hubungi instansi')
                ->screenshot('uat049_detail_instansi_publik');
        });
    }

    public function test_uat_050_admin_crud_layanan_per_instansi(): void
    {
        $admin = $this->admin();
        $instansi = InstansiBantuan::query()
            ->where('nama_instansi', 'Lembaga Sahabat Setara')
            ->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $instansi) {
            // 1. Buka /admin/instansi/{id}/layanan
            $browser->loginAs($admin)
                ->visit('/admin/instansi/'.$instansi->instansi_id.'/layanan')
                ->assertSee('Layanan & kontak bantuan')
                ->assertSee($instansi->nama_instansi);

            // 2. Tambah layanan "Pendampingan hukum"
            $browser->click('a[href$="/instansi/'.$instansi->instansi_id.'/layanan/create"]')
                ->waitForText('Tambah layanan bantuan')
                ->type('nama_layanan', 'Pendampingan hukum')
                ->type('deskripsi', 'Informasi hak dan pendampingan langkah hukum bagi penyintas.')
                ->press('Simpan layanan')
                ->waitForText('Layanan bantuan berhasil ditambahkan.')
                ->assertSee('Pendampingan hukum')
                ->screenshot('uat050_layanan_tambah');

            $layanan = LayananBantuan::query()
                ->where('instansi_id', $instansi->instansi_id)
                ->where('nama_layanan', 'Pendampingan hukum')
                ->firstOrFail();

            // 3. Ubah layanan
            $browser->click('a[href$="/instansi/'.$instansi->instansi_id.'/layanan/'.$layanan->layanan_id.'/edit"]')
                ->waitForText('Ubah layanan bantuan')
                ->clear('nama_layanan')
                ->type('nama_layanan', 'Pendampingan hukum (Diperbarui)')
                ->clear('deskripsi')
                ->type('deskripsi', 'Informasi hak dan pendampingan langkah hukum terpadu bagi penyintas.')
                ->press('Simpan perubahan')
                ->waitForText('Layanan bantuan berhasil diperbarui.')
                ->assertSee('Pendampingan hukum (Diperbarui)')
                ->screenshot('uat050_layanan_ubah');

            // 4. Hapus layanan
            $browser->driver->findElement(
                WebDriverBy::xpath("//tbody/tr[td[normalize-space()='Pendampingan hukum (Diperbarui)']]//button[normalize-space()='Hapus']")
            )->click();

            $browser->waitForText('Ya, hapus layanan')
                ->press('Ya, hapus layanan')
                ->waitForText('Layanan bantuan berhasil dihapus.')
                ->assertDontSee('Pendampingan hukum (Diperbarui)')
                ->screenshot('uat050_layanan_hapus');

            $this->assertDatabaseMissing('layanan_bantuan', [
                'layanan_id' => $layanan->layanan_id,
            ]);
        });
    }

    public function test_uat_051_detail_layanan(): void
    {
        $admin = $this->admin();
        $layanan = LayananBantuan::query()->with('instansi')->firstOrFail();
        $instansi = $layanan->instansi;

        $this->browse(function (Browser $browser) use ($admin, $instansi, $layanan) {
            // 1. Buka /admin/instansi/{id}/layanan/{id}
            $browser->loginAs($admin)
                ->visit('/admin/instansi/'.$instansi->instansi_id.'/layanan/'.$layanan->layanan_id)
                ->screenshot('uat051_detail_layanan')
                ->assertSee('DETAIL LAYANAN BANTUAN')
                ->assertSee($layanan->nama_layanan)
                ->assertSee($layanan->deskripsi)
                ->assertSee($instansi->nama_instansi);
        });
    }

    public function test_uat_052_admin_crud_kontak_bantuan(): void
    {
        $admin = $this->admin();
        $instansi = InstansiBantuan::query()
            ->where('nama_instansi', 'Lembaga Sahabat Setara')
            ->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $instansi) {
            // 1. Buka /admin/instansi/{id}/kontak
            $browser->loginAs($admin)
                ->visit('/admin/instansi/'.$instansi->instansi_id.'/kontak')
                ->assertSee('Layanan & kontak bantuan')
                ->assertSee('Kontak bantuan')
                ->assertSee($instansi->nama_instansi);

            // 2. Tambah hotline "129 SAPA"
            $browser->click('a[href$="/instansi/'.$instansi->instansi_id.'/kontak/create"]')
                ->waitForText('Tambah kontak bantuan')
                ->select('jenis_kontak', 'hotline')
                ->type('nilai_kontak', '129 SAPA')
                ->type('keterangan', 'Layanan SAPA 129 aktif 24 jam')
                ->press('Simpan kontak')
                ->waitForText('Kontak bantuan berhasil ditambahkan.')
                ->assertSee('Hotline')
                ->assertSee('129 SAPA')
                ->screenshot('uat052_kontak_tambah');

            $kontak = KontakBantuan::query()
                ->where('instansi_id', $instansi->instansi_id)
                ->where('nilai_kontak', '129 SAPA')
                ->firstOrFail();

            // 3. Ubah kontak
            $browser->click('a[href$="/instansi/'.$instansi->instansi_id.'/kontak/'.$kontak->kontak_id.'/edit"]')
                ->waitForText('Ubah kontak bantuan')
                ->clear('nilai_kontak')
                ->type('nilai_kontak', '129 SAPA (Diperbarui)')
                ->press('Simpan perubahan')
                ->waitForText('Kontak bantuan berhasil diperbarui.')
                ->assertSee('129 SAPA (Diperbarui)')
                ->screenshot('uat052_kontak_ubah');

            // 4. Hapus kontak
            $browser->driver->findElement(
                WebDriverBy::xpath("//tbody/tr[td[normalize-space()='129 SAPA (Diperbarui)']]//button[normalize-space()='Hapus']")
            )->click();

            $browser->waitForText('Ya, hapus kontak')
                ->press('Ya, hapus kontak')
                ->waitForText('Kontak bantuan berhasil dihapus.')
                ->assertDontSee('129 SAPA (Diperbarui)')
                ->screenshot('uat052_kontak_hapus');

            $this->assertDatabaseMissing('kontak_bantuan', [
                'kontak_id' => $kontak->kontak_id,
            ]);
        });
    }

    public function test_uat_053_detail_kontak_bantuan(): void
    {
        $admin = $this->admin();
        $kontak = KontakBantuan::query()->with('instansi')->firstOrFail();
        $instansi = $kontak->instansi;

        $this->browse(function (Browser $browser) use ($admin, $instansi, $kontak) {
            // 1. Buka /admin/instansi/{id}/kontak/{id}
            $browser->loginAs($admin)
                ->visit('/admin/instansi/'.$instansi->instansi_id.'/kontak/'.$kontak->kontak_id)
                ->screenshot('uat053_detail_kontak')
                ->assertSee('DETAIL KONTAK BANTUAN')
                ->assertSee($kontak->label_jenis_kontak)
                ->assertSee($kontak->nilai_kontak)
                ->assertSee($instansi->nama_instansi);
        });
    }

    public function test_uat_054_admin_crud_faq(): void
    {
        $admin = $this->admin();

        $this->browse(function (Browser $browser) use ($admin) {
            // 1. Buka /admin/faq
            $browser->loginAs($admin)
                ->visit('/admin/faq')
                ->assertSee('Manajemen FAQ / Pusat Bantuan');

            // 2. Tambah FAQ "Apakah identitas saya aman?"
            $browser->click('a[href$="/admin/faq/create"]')
                ->waitForText('Tambah FAQ')
                ->type('pertanyaan', 'Apakah identitas saya aman?')
                ->type('jawaban', 'Ya, identitas Anda dijaga kerahasiaannya dan Anda dapat menggunakan alias.');
            $browser->script("document.querySelector('input[name=\"status_publikasi\"][value=\"published\"]').click();");
            $browser->press('Simpan FAQ')
                ->waitForLocation('/admin/faq')
                ->waitForText('FAQ berhasil ditambahkan.')
                ->assertSee('Apakah identitas saya aman?')
                ->screenshot('uat054_faq_tambah');

            $faq = Faq::query()
                ->where('pertanyaan', 'Apakah identitas saya aman?')
                ->firstOrFail();

            // 3. Ubah FAQ
            $browser->click('a[href$="/admin/faq/'.$faq->faq_id.'/edit"]')
                ->waitForText('Ubah FAQ')
                ->clear('pertanyaan')
                ->type('pertanyaan', 'Apakah identitas saya aman? (Diperbarui)')
                ->clear('jawaban')
                ->type('jawaban', 'Ya, identitas dan data pribadi Anda dilindungi sepenuhnya di RuangAman.')
                ->press('Simpan perubahan')
                ->waitForLocation('/admin/faq')
                ->waitForText('FAQ berhasil diperbarui.')
                ->assertSee('Apakah identitas saya aman? (Diperbarui)')
                ->screenshot('uat054_faq_ubah');

            // 4. Hapus FAQ
            $browser->driver->findElement(
                WebDriverBy::xpath("//tbody/tr[.//a[normalize-space()='Apakah identitas saya aman? (Diperbarui)']]//button[normalize-space()='Hapus']")
            )->click();

            $browser->waitForText('Ya, hapus FAQ')
                ->press('Ya, hapus FAQ')
                ->waitForLocation('/admin/faq')
                ->waitForText('FAQ berhasil dihapus.')
                ->within('tbody', function (Browser $table) {
                    $table->assertDontSee('Apakah identitas saya aman? (Diperbarui)');
                })
                ->screenshot('uat054_faq_hapus');

            $this->assertDatabaseMissing('faq', [
                'faq_id' => $faq->faq_id,
            ]);
        });
    }

    public function test_uat_055_pusat_bantuan_publik_dan_pencarian(): void
    {
        // Precondition: Ada FAQ aktif yang relevan dengan kata kunci uji "identitas"
        Faq::query()->create([
            'pertanyaan' => 'Apakah identitas saya aman?',
            'jawaban' => 'Ya, identitas Anda dijaga kerahasiaannya melalui penggunaan alias.',
            'status_publikasi' => Faq::STATUS_PUBLISHED,
            'urutan' => 7,
        ]);

        $this->browse(function (Browser $browser) {
            // 1. Buka /pusat-bantuan sebagai Publik
            $browser->logout()
                ->visit('/pusat-bantuan')
                ->assertSee('Ada yang ingin Anda ketahui?')
                ->assertSee('Apakah identitas saya aman?')
                ->screenshot('uat055_pusat_bantuan_publik');

            // 2. Cari kata kunci "identitas"
            $browser->type('search', 'identitas')
                ->press('Cari jawaban')
                ->waitUntil("new URLSearchParams(window.location.search).get('search') === 'identitas'")
                ->assertSee('Apakah identitas saya aman?')
                ->assertDontSee('Apa yang dilakukan tombol Keluar Cepat?')
                ->screenshot('uat055_pencarian_faq');
        });
    }
}
