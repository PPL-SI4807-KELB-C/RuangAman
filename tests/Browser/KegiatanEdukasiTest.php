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

    public function test_uat_040_pelapor_mendaftar_kegiatan(): void
    {
        $pelapor = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();

        $kegiatan = KegiatanEdukasi::query()->create([
            'judul' => 'Webinar Pemulihan Penyintas UAT-040',
            'deskripsi' => 'Kegiatan terbuka untuk pendaftaran peserta mandiri.',
            'narasumber' => 'Dr. Maya Larasati, M.Psi.',
            'tanggal_mulai' => now()->addDays(4)->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '11:00:00',
            'metode' => KegiatanEdukasi::METODE_ONLINE,
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/uat-040',
            'kuota' => 30,
            'status' => KegiatanEdukasi::STATUS_TAYANG,
        ]);

        $this->browse(function (Browser $browser) use ($pelapor, $kegiatan) {
            // 1-3. Buka /edukasi, buka detail kegiatan, klik Daftar
            $browser->loginAs($pelapor)
                ->visit('/edukasi')
                ->waitForText('Webinar Pemulihan Penyintas UAT-040')
                ->visit("/edukasi/{$kegiatan->kegiatan_id}")
                ->waitForText('Daftar sekarang')
                ->press('Daftar sekarang')
                ->waitForText('Ya, Daftar Sekarang')
                ->press('Ya, Daftar Sekarang')
                ->waitForText('Anda berhasil mendaftar pada kegiatan')
                ->screenshot('uat040_pbi05_daftar_kegiatan');
        });

        $this->assertDatabaseHas('pendaftaran_kegiatan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'user_id' => $pelapor->user_id,
            'status_pendaftaran' => PendaftaranKegiatan::STATUS_AKTIF,
        ]);
    }

    public function test_uat_041_pendaftaran_saya_dan_pembatalan(): void
    {
        $pelapor = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();

        $kegiatan = KegiatanEdukasi::query()->create([
            'judul' => 'Lokakarya Ruang Aman UAT-041',
            'deskripsi' => 'Kegiatan untuk pengujian pembatalan pendaftaran.',
            'narasumber' => 'Bagas Prasetya, S.Psi.',
            'tanggal_mulai' => now()->addDays(6)->toDateString(),
            'waktu_mulai' => '13:00:00',
            'waktu_selesai' => '15:00:00',
            'metode' => KegiatanEdukasi::METODE_OFFLINE,
            'lokasi_atau_tautan' => 'Aula RuangAman Bandung',
            'kuota' => 25,
            'status' => KegiatanEdukasi::STATUS_TAYANG,
        ]);

        $pendaftaran = PendaftaranKegiatan::query()->create([
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'user_id' => $pelapor->user_id,
            'status_pendaftaran' => PendaftaranKegiatan::STATUS_AKTIF,
        ]);

        $this->browse(function (Browser $browser) use ($pelapor) {
            // 1-2. Buka /pendaftaran-saya lalu batalkan pendaftaran
            $browser->loginAs($pelapor)
                ->visit('/pendaftaran-saya')
                ->waitForText('Lokakarya Ruang Aman UAT-041')
                ->press('Batalkan')
                ->waitForText('Ya, Batalkan')
                ->press('Ya, Batalkan')
                ->waitForText('berhasil dibatalkan.')
                ->screenshot('uat041_pbi05_batal_pendaftaran');
        });

        $this->assertDatabaseHas('pendaftaran_kegiatan', [
            'pendaftaran_id' => $pendaftaran->pendaftaran_id,
            'status_pendaftaran' => PendaftaranKegiatan::STATUS_DIBATALKAN,
        ]);
    }

    public function test_uat_042_admin_verifikasi_kehadiran_peserta(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $pelapor = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();

        $kegiatan = KegiatanEdukasi::query()->create([
            'judul' => 'Diskusi Edukasi Hari Ini UAT-042',
            'deskripsi' => 'Kegiatan dengan waktu mulai hari ini yang sudah berlangsung.',
            'narasumber' => 'Rina Kusuma, M.Psi.',
            'tanggal_mulai' => now()->toDateString(),
            'waktu_mulai' => '00:05:00',
            'waktu_selesai' => '23:55:00',
            'metode' => KegiatanEdukasi::METODE_ONLINE,
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/uat-042',
            'kuota' => 40,
            'status' => KegiatanEdukasi::STATUS_TAYANG,
        ]);

        $pendaftaran = PendaftaranKegiatan::query()->create([
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'user_id' => $pelapor->user_id,
            'status_pendaftaran' => PendaftaranKegiatan::STATUS_AKTIF,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kegiatan) {
            // 1-2. Buka detail kegiatan di Admin, tandai peserta hadir
            $browser->loginAs($admin)
                ->visit("/admin/kegiatan-edukasi/{$kegiatan->kegiatan_id}")
                ->waitForText('Verifikasi kehadiran dibuka')
                ->press('Tandai Hadir')
                ->waitForText('Ya, Tandai Hadir')
                ->press('Ya, Tandai Hadir')
                ->waitForText('Hadir')
                ->screenshot('uat042_pbi05_verifikasi_hadir');
        });

        $this->assertDatabaseHas('pendaftaran_kegiatan', [
            'pendaftaran_id' => $pendaftaran->pendaftaran_id,
            'status_pendaftaran' => PendaftaranKegiatan::STATUS_HADIR,
        ]);
    }
}
