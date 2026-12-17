<?php

namespace Tests\Browser;

use App\Models\GlosariumKbg;
use App\Models\HalamanInformasi;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Cross testing PIC Fauzi terhadap PBI-01, PBI-02, dan PBI-03 milik Ghalib.
 * Partisi pengujian mengikuti tab UAT Test Cases: UAT-008 s.d. UAT-013.
 *  - Admin Kasus: tambah, ubah, hapus data valid -> tersimpan, berubah, terhapus
 *  - Publik: konten Published / sedang tayang tampil; Draft, belum tayang,
 *    sudah berakhir, dan arsip tidak tampil
 *  - Pencarian glosarium: hanya istilah yang cocok ditampilkan
 * Data uji memakai DatabaseSeeder pada SQLite khusus Dusk.
 */
class KontenInformasiTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected $seed = true;

    private function admin(): User
    {
        return User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();
    }

    /** Klik tombol "Hapus" yang terlihat, lalu tombol konfirmasi modal global (teks diawali "Ya,"). */
    private function hapusLewatModal(Browser $browser): void
    {
        $browser->script("[...document.querySelectorAll('button')].find(b => b.offsetParent !== null && b.innerText.trim() === 'Hapus').click();");
        $browser->pause(500);
        $browser->script("[...document.querySelectorAll('button')].find(b => b.offsetParent !== null && b.innerText.trim().startsWith('Ya,')).click();");
    }

    /** Isi input type="date" lewat JavaScript agar tidak bergantung format tanggal lokal Chrome. */
    private function isiTanggal(Browser $browser, string $name, string $tanggal): void
    {
        $browser->script("document.querySelector('input[name={$name}]').value = '{$tanggal}';");
    }

    public function test_uat_008_admin_crud_halaman_informasi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/admin/halaman-informasi/create')
                ->type('judul', 'Panduan UAT')
                ->type('isi', 'Isi halaman Panduan UAT untuk pengujian penerimaan pengguna.')
                ->select('status_publikasi', HalamanInformasi::STATUS_PUBLISHED)
                ->press('Simpan Halaman')
                ->waitForText('berhasil ditambahkan')
                ->screenshot('uat008_halaman_ditambah');

            $halaman = HalamanInformasi::query()->where('judul', 'Panduan UAT')->firstOrFail();

            $browser->visit('/admin/halaman-informasi/'.$halaman->getRouteKey().'/edit')
                ->type('isi', 'Isi halaman Panduan UAT sudah diperbarui oleh Admin.')
                ->press('Simpan Perubahan')
                ->waitForText('berhasil diperbarui')
                ->assertSee('sudah diperbarui oleh Admin')
                ->screenshot('uat008_halaman_diubah');

            $browser->visit('/admin/halaman-informasi?search='.urlencode('Panduan UAT'))
                ->assertSee('Panduan UAT');
            $this->hapusLewatModal($browser);
            $browser->waitForText('berhasil dihapus')
                ->screenshot('uat008_halaman_dihapus');
        });

        $this->assertDatabaseMissing('halaman_informasi', ['judul' => 'Panduan UAT']);
    }

    public function test_uat_009_halaman_informasi_publik_hanya_yang_terbit(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/halaman/tentang-ruangaman')
                ->assertSee('Tentang RuangAman')
                ->screenshot('uat009_halaman_terbit')
                ->visit('/halaman/struktur-organisasi-pengelola')
                ->assertSee('403')
                ->assertDontSee('masih dalam penyusunan')
                ->screenshot('uat009_halaman_draf_ditolak');
        });
    }

    public function test_uat_010_admin_crud_glosarium(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/admin/glosarium/create')
                ->type('istilah', 'Istilah Uji UAT')
                ->type('kategori', 'Uji UAT')
                ->type('definisi', 'Definisi awal istilah untuk pengujian penerimaan pengguna.')
                ->select('status_publikasi', GlosariumKbg::STATUS_PUBLISHED)
                ->press('Simpan Istilah')
                ->waitForText('berhasil ditambahkan')
                ->screenshot('uat010_istilah_ditambah');

            $istilah = GlosariumKbg::query()->where('istilah', 'Istilah Uji UAT')->firstOrFail();

            $browser->visit('/admin/glosarium/'.$istilah->getRouteKey().'/edit')
                ->type('definisi', 'Definisi istilah sudah diperbarui oleh Admin.')
                ->press('Simpan Perubahan')
                ->waitForText('berhasil diperbarui')
                ->screenshot('uat010_istilah_diubah');

            $this->assertSame('Definisi istilah sudah diperbarui oleh Admin.', $istilah->fresh()->definisi);

            $browser->visit('/admin/glosarium?search='.urlencode('Istilah Uji UAT'))
                ->assertSee('Istilah Uji UAT');
            $this->hapusLewatModal($browser);
            $browser->waitForText('berhasil dihapus')
                ->screenshot('uat010_istilah_dihapus');
        });

        $this->assertDatabaseMissing('glosarium_kbg', ['istilah' => 'Istilah Uji UAT']);
    }

    public function test_uat_011_pencarian_glosarium_publik(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/glosarium')
                ->assertSee('Doxing')
                ->type('search', 'online')
                ->keys('input[name=search]', '{enter}')
                ->waitForText('cocok dengan pencarian')
                ->assertSee('Kekerasan Berbasis Gender Online (KBGO)')
                ->assertDontSee('Doxing')
                ->assertDontSee('Relasi Kuasa')
                ->screenshot('uat011_cari_online');
        });
    }

    public function test_uat_012_admin_crud_pengumuman_dengan_periode_tayang(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/admin/pengumuman/create')
                ->type('judul', 'Pengumuman Uji UAT')
                ->type('isi', 'Isi pengumuman untuk pengujian penerimaan pengguna.');
            $this->isiTanggal($browser, 'mulai_tayang', '2026-12-10');
            $this->isiTanggal($browser, 'akhir_tayang', '2026-12-20');
            $browser->select('status', Pengumuman::STATUS_AKTIF)
                ->press('Simpan Pengumuman')
                ->waitForText('berhasil ditambahkan')
                ->screenshot('uat012_pengumuman_ditambah');

            $pengumuman = Pengumuman::query()->where('judul', 'Pengumuman Uji UAT')->firstOrFail();
            $this->assertSame('2026-12-10', $pengumuman->mulai_tayang->toDateString());
            $this->assertSame('2026-12-20', $pengumuman->akhir_tayang->toDateString());

            $browser->visit('/admin/pengumuman/'.$pengumuman->getRouteKey().'/edit')
                ->type('judul', 'Pengumuman Uji UAT Diperbarui')
                ->press('Simpan Perubahan')
                ->waitForText('berhasil diperbarui')
                ->screenshot('uat012_pengumuman_diubah');

            $browser->visit('/admin/pengumuman?search='.urlencode('Pengumuman Uji UAT Diperbarui'))
                ->assertSee('Pengumuman Uji UAT Diperbarui');
            $this->hapusLewatModal($browser);
            $browser->waitForText('berhasil dihapus')
                ->screenshot('uat012_pengumuman_dihapus');
        });

        $this->assertDatabaseMissing('pengumuman', ['judul' => 'Pengumuman Uji UAT Diperbarui']);
    }

    public function test_uat_013_pengumuman_publik_hanya_yang_sedang_tayang(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/pengumuman')
                ->assertSee('Layanan konseling daring dibuka setiap hari kerja')
                ->assertDontSee('Pendaftaran webinar KBGO dibuka minggu depan')
                ->assertDontSee('Pemeliharaan sistem pada akhir bulan')
                ->assertDontSee('Pengumuman lama yang telah diarsipkan')
                ->screenshot('uat013_daftar_pengumuman_publik')
                ->clickLink('Layanan konseling daring dibuka setiap hari kerja')
                ->waitForText('Layanan konseling daring')
                ->screenshot('uat013_detail_pengumuman');
        });
    }
}
