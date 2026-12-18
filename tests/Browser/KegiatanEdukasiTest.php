<?php

namespace Tests\Browser;

use App\Models\KegiatanEdukasi;
use App\Models\PendaftaranKegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) untuk modul Kegiatan/Webinar Edukasi (PIC Tester: Altaf):
 *  - PBI-05 (Manajemen Kegiatan/Webinar Edukasi): UAT-039, UAT-040, UAT-041, UAT-042
 * Partisi input yang diuji:
 *  - CRUD penuh kegiatan/webinar edukasi oleh Admin Kasus (tambah, ubah, hapus kegiatan tanpa pendaftar)
 *  - Pendaftaran mandiri oleh Pelapor pada kegiatan berstatus tayang yang belum dimulai
 *  - Daftar "Pendaftaran Saya" dan pembatalan pendaftaran oleh Pelapor
 *  - Verifikasi kehadiran peserta (Tandai Hadir) oleh Admin Kasus pada kegiatan yang sudah dimulai
 * Data uji memakai DatabaseSeeder pada database SQLite lokal khusus Dusk (password: "password").
 */
class KegiatanEdukasiTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Jalankan DatabaseSeeder setelah migrasi agar akun uji tersedia. */
    protected $seed = true;

    private function setFieldValue(Browser $browser, string $name, string $value): void
    {
        $jsonValue = json_encode($value, JSON_THROW_ON_ERROR);

        $browser->script("
            const el = document.querySelector('[name=\"{$name}\"]');
            if (el) {
                el.value = {$jsonValue};
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }
        ");
    }

    public function test_uat_039_admin_crud_kegiatan_webinar(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $tanggalMulai = now()->addDays(5)->format('Y-m-d');

        $this->browse(function (Browser $browser) use ($admin, $tanggalMulai) {
            // 1-2. Buka /admin/kegiatan-edukasi lalu tambah kegiatan Webinar "Mengenali KBGO"
            $browser->loginAs($admin)
                ->visit('/admin/kegiatan-edukasi')
                ->waitForText('Manajemen Kegiatan & Webinar Edukasi')
                ->clickLink('Tambah Kegiatan')
                ->waitForLocation('/admin/kegiatan-edukasi/create')
                ->type('judul', 'Mengenali KBGO')
                ->type('narasumber', 'Rina Kusuma, M.Psi.')
                ->clear('kuota')
                ->type('kuota', '50')
                ->type('deskripsi', 'Webinar edukasi pencegahan kekerasan berbasis gender online.');

            $this->setFieldValue($browser, 'tanggal_mulai', $tanggalMulai);
            $this->setFieldValue($browser, 'waktu_mulai', '10:00');
            $this->setFieldValue($browser, 'waktu_selesai', '12:00');

            $browser->select('metode', KegiatanEdukasi::METODE_ONLINE)
                ->select('status', KegiatanEdukasi::STATUS_TAYANG)
                ->type('lokasi_atau_tautan', 'https://meet.ruangaman.test/webinar-kbgo')
                ->press('Simpan Kegiatan')
                ->waitForText('berhasil ditambahkan')
                ->assertSee('Mengenali KBGO')
                ->screenshot('uat039_pbi05_tambah_kegiatan');

            // 3. Ubah kegiatan
            $browser->clickLink('Ubah Kegiatan')
                ->waitForText('Ubah Kegiatan Edukasi')
                ->clear('judul')
                ->type('judul', 'Mengenali KBGO di Ruang Digital')
                ->press('Simpan Perubahan')
                ->waitForText('berhasil diperbarui')
                ->assertSee('Mengenali KBGO di Ruang Digital')
                ->screenshot('uat039_pbi05_ubah_kegiatan');

            // 4. Hapus kegiatan
            $browser->press('Hapus')
                ->waitForText('Ya, Hapus Permanen')
                ->press('Ya, Hapus Permanen')
                ->waitForLocation('/admin/kegiatan-edukasi')
                ->waitForText('berhasil dihapus')
                ->screenshot('uat039_pbi05_hapus_kegiatan');
        });

        $this->assertDatabaseMissing('kegiatan_edukasi', [
            'judul' => 'Mengenali KBGO di Ruang Digital',
        ]);
    }
}
