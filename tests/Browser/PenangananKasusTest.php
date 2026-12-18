<?php

namespace Tests\Browser;

use App\Models\LaporanKasus;
use App\Models\LogPenanganan;
use App\Models\PenangananKasus;
use App\Models\StatusKasus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) untuk modul Penanganan Kasus (PIC Tester: Altaf):
 *  - PBI-04 (Manajemen Status & Penugasan Kasus): UAT-022, UAT-023, UAT-024, UAT-025
 *  - PBI-06 (Log Penanganan Kasus): UAT-026, UAT-027, UAT-028
 * Partisi input yang diuji:
 *  - CRUD master status kasus yang belum dipakai laporan & akses halaman detail status
 *  - Pembuatan dan perubahan penugasan laporan kasus ke konselor pendamping
 *  - Pencatatan dan pembaruan log penanganan manual oleh Admin Kasus
 *  - Isolasi daftar log penanganan kasus sesuai konselor yang ditugaskan
 * Data uji memakai DatabaseSeeder pada database SQLite lokal khusus Dusk (password: "password").
 */
class PenangananKasusTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Jalankan DatabaseSeeder setelah migrasi agar akun dan status kasus uji tersedia. */
    protected $seed = true;

    private function buatLaporanUji(string $kode, string $namaStatus = 'Proses'): LaporanKasus
    {
        $pelapor = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();
        $status = StatusKasus::where('nama_status', $namaStatus)->firstOrFail();

        return LaporanKasus::query()->create([
            'user_id' => $pelapor->user_id,
            'status_id' => $status->status_id,
            'kode_laporan' => $kode,
            'judul' => 'Laporan Uji '.$kode,
            'kategori_kekerasan' => 'Psikis',
            'lokasi_kejadian' => 'Bandung',
            'kronologi' => 'Kronologi laporan uji untuk pengujian UAT penanganan kasus.',
            'waktu_kejadian' => now()->subDays(2),
            'tingkat_urgensi' => 'sedang',
            'mode_anonim' => true,
        ]);
    }

    public function test_uat_022_admin_crud_master_status_kasus(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin) {
            // 1 & 2. Buka /admin/status-kasus dan tambah status "Dirujuk"
            $browser->loginAs($admin)
                ->visit('/admin/status-kasus')
                ->waitForText('Manajemen Status Kasus')
                ->clickLink('Tambah Status')
                ->waitForLocation('/admin/status-kasus/create')
                ->type('nama_status', 'Dirujuk')
                ->type('deskripsi', 'Kasus dirujuk ke lembaga mitra layanan lanjutan.')
                ->press('Simpan Status')
                ->waitForLocation('/admin/status-kasus')
                ->waitForText('berhasil ditambahkan.')
                ->assertSee('Dirujuk')
                ->screenshot('uat022_pbi04_tambah_status');

            $dirujuk = StatusKasus::where('nama_status', 'Dirujuk')->firstOrFail();

            // 3. Ubah status "Dirujuk"
            $browser->visit("/admin/status-kasus/{$dirujuk->status_id}/edit")
                ->waitForText('Ubah Status Kasus')
                ->clear('deskripsi')
                ->type('deskripsi', 'Kasus dirujuk ke instansi bantuan hukum dan psikologis.')
                ->press('Perbarui Status')
                ->waitForLocation('/admin/status-kasus')
                ->waitForText('berhasil diperbarui.')
                ->assertSee('Kasus dirujuk ke instansi bantuan hukum dan psikologis.')
                ->screenshot('uat022_pbi04_ubah_status');

            // 4. Hapus status "Dirujuk" yang tidak dipakai
            $browser->script("
                const rows = Array.from(document.querySelectorAll('tbody tr'));
                const targetRow = rows.find(r => r.textContent.includes('Dirujuk'));
                const btn = targetRow ? Array.from(targetRow.querySelectorAll('button')).find(b => b.textContent.trim() === 'Hapus') : null;
                if (btn) btn.click();
            ");

            $browser->waitForText('Ya, Hapus')
                ->press('Ya, Hapus')
                ->waitForLocation('/admin/status-kasus')
                ->waitForText("Status kasus 'Dirujuk' berhasil dihapus.")
                ->screenshot('uat022_pbi04_hapus_status');
        });

        $this->assertDatabaseMissing('status_kasus', ['nama_status' => 'Dirujuk']);
    }

    public function test_uat_023_detail_status_kasus(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $status = StatusKasus::orderBy('status_id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $status) {
            $browser->loginAs($admin)
                ->visit("/admin/status-kasus/{$status->status_id}")
                ->screenshot('uat023_pbi04_detail_status')
                ->assertDontSee('Fatal error')
                ->assertDontSee('Server Error')
                ->assertDontSee('Internal Server Error')
                ->assertDontSee('BadMethodCallException')
                ->assertDontSee('does not exist');
        });
    }

    public function test_uat_024_tugaskan_laporan_ke_konselor(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $mayaUser = User::where('email', 'konselor.maya@ruangaman.test')->firstOrFail();
        $laporan = $this->buatLaporanUji('RA-2026-UAT024', 'Pending');

        $this->browse(function (Browser $browser) use ($admin, $mayaUser, $laporan) {
            // 1-3. Buka /admin/penanganan-kasus/create, pilih laporan dan konselor Maya, simpan
            $browser->loginAs($admin)
                ->visit('/admin/penanganan-kasus/create')
                ->waitForText('Penugasan Kasus Baru')
                ->select('laporan_id', (string) $laporan->laporan_id)
                ->select('petugas_id', (string) $mayaUser->user_id)
                ->press('Simpan Penugasan')
                ->waitForText('Penugasan kasus berhasil dibuat.')
                ->assertSee($laporan->kode_laporan)
                ->assertSee('Maya Larasati')
                ->screenshot('uat024_pbi04_tugaskan_konselor');

            // Verifikasi laporan tampil di daftar Konselor
            $browser->loginAs($mayaUser)
                ->visit('/dashboard')
                ->waitForText('Dashboard Konselor')
                ->assertSee($laporan->kode_laporan)
                ->screenshot('uat024_pbi04_daftar_konselor');
        });

        $this->assertDatabaseHas('penanganan_kasus', [
            'laporan_id' => $laporan->laporan_id,
            'petugas_id' => $mayaUser->user_id,
        ]);
    }

    public function test_uat_025_ubah_penugasan_konselor(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $mayaUser = User::where('email', 'konselor.maya@ruangaman.test')->firstOrFail();
        $bagasUser = User::where('email', 'konselor.bagas@ruangaman.test')->firstOrFail();
        $laporan = $this->buatLaporanUji('RA-2026-UAT025', 'Proses');

        $penanganan = PenangananKasus::query()->create([
            'laporan_id' => $laporan->laporan_id,
            'petugas_id' => $mayaUser->user_id,
            'tanggal_mulai' => now()->toDateString(),
            'catatan' => 'Penugasan awal ke Maya.',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $bagasUser, $penanganan) {
            // 1-3. Buka penugasan, ganti konselor ke Bagas, simpan
            $browser->loginAs($admin)
                ->visit("/admin/penanganan-kasus/{$penanganan->penanganan_id}")
                ->waitForText('Informasi Penugasan')
                ->clickLink('Ubah Penugasan')
                ->waitForLocation("/admin/penanganan-kasus/{$penanganan->penanganan_id}/edit")
                ->select('petugas_id', (string) $bagasUser->user_id)
                ->press('Perbarui Penugasan')
                ->waitForLocation("/admin/penanganan-kasus/{$penanganan->penanganan_id}")
                ->waitForText('Penugasan kasus berhasil diperbarui.')
                ->assertSee('Bagas Prasetya')
                ->screenshot('uat025_pbi04_ubah_penugasan');
        });

        $this->assertDatabaseHas('penanganan_kasus', [
            'penanganan_id' => $penanganan->penanganan_id,
            'petugas_id' => $bagasUser->user_id,
        ]);
    }

    public function test_uat_026_admin_mencatat_log_penanganan_manual(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $konselor = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $laporan = $this->buatLaporanUji('RA-2026-UAT026', 'Proses');

        $penanganan = PenangananKasus::query()->create([
            'laporan_id' => $laporan->laporan_id,
            'petugas_id' => $konselor->user_id,
            'tanggal_mulai' => now()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($admin, $penanganan) {
            // 1-4. Buka /log-penanganan/create, pilih laporan, isi catatan, simpan
            $browser->loginAs($admin)
                ->visit('/log-penanganan/create')
                ->waitForText('Tambah Catatan Aktivitas Manual')
                ->select('penanganan_id', (string) $penanganan->penanganan_id)
                ->type('aktivitas', 'Konseling awal via telepon')
                ->press('Simpan Catatan Manual')
                ->waitForText('Catatan manual penanganan kasus berhasil ditambahkan.')
                ->assertSee('Konseling awal via telepon')
                ->screenshot('uat026_pbi06_tambah_log');
        });

        $this->assertDatabaseHas('log_penanganan', [
            'penanganan_id' => $penanganan->penanganan_id,
            'aktivitas' => 'Konseling awal via telepon',
        ]);
    }

    public function test_uat_027_admin_mengubah_log_penanganan(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $konselor = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $laporan = $this->buatLaporanUji('RA-2026-UAT027', 'Proses');

        $penanganan = PenangananKasus::query()->create([
            'laporan_id' => $laporan->laporan_id,
            'petugas_id' => $konselor->user_id,
            'tanggal_mulai' => now()->toDateString(),
        ]);

        $log = LogPenanganan::query()->create([
            'penanganan_id' => $penanganan->penanganan_id,
            'laporan_id' => $laporan->laporan_id,
            'user_id' => $admin->user_id,
            'jenis_log' => LogPenanganan::JENIS_MANUAL,
            'aktivitas' => 'Catatan awal sebelum diubah',
            'waktu' => now()->subHour(),
        ]);

        $this->browse(function (Browser $browser) use ($admin, $log) {
            // 1-3. Buka log, klik Ubah Catatan, simpan perubahan
            $browser->loginAs($admin)
                ->visit("/log-penanganan/{$log->log_id}")
                ->waitForText('Catatan awal sebelum diubah')
                ->clickLink('Ubah Catatan')
                ->waitForLocation("/log-penanganan/{$log->log_id}/edit")
                ->clear('aktivitas')
                ->type('aktivitas', 'Catatan diperbarui melalui pengujian UAT')
                ->press('Simpan Perubahan')
                ->waitForLocation("/log-penanganan/{$log->log_id}")
                ->waitForText('Catatan manual penanganan kasus berhasil diperbarui.')
                ->assertSee('Catatan diperbarui melalui pengujian UAT')
                ->screenshot('uat027_pbi06_ubah_log');
        });

        $this->assertDatabaseHas('log_penanganan', [
            'log_id' => $log->log_id,
            'aktivitas' => 'Catatan diperbarui melalui pengujian UAT',
        ]);
    }

    public function test_uat_028_konselor_melihat_log_kasus_yang_ditangani(): void
    {
        $konselor = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $bagas = User::where('email', 'konselor.bagas@ruangaman.test')->firstOrFail();

        $laporanSendiri = $this->buatLaporanUji('RA-2026-UAT028A', 'Proses');
        $penangananSendiri = PenangananKasus::query()->create([
            'laporan_id' => $laporanSendiri->laporan_id,
            'petugas_id' => $konselor->user_id,
            'tanggal_mulai' => now()->toDateString(),
        ]);
        LogPenanganan::query()->create([
            'penanganan_id' => $penangananSendiri->penanganan_id,
            'laporan_id' => $laporanSendiri->laporan_id,
            'user_id' => $konselor->user_id,
            'jenis_log' => LogPenanganan::JENIS_MANUAL,
            'aktivitas' => 'Log khusus kasus milik Konselor Demo',
            'waktu' => now()->subMinutes(30),
        ]);

        $laporanLain = $this->buatLaporanUji('RA-2026-UAT028B', 'Proses');
        $penangananLain = PenangananKasus::query()->create([
            'laporan_id' => $laporanLain->laporan_id,
            'petugas_id' => $bagas->user_id,
            'tanggal_mulai' => now()->toDateString(),
        ]);
        LogPenanganan::query()->create([
            'penanganan_id' => $penangananLain->penanganan_id,
            'laporan_id' => $laporanLain->laporan_id,
            'user_id' => $bagas->user_id,
            'jenis_log' => LogPenanganan::JENIS_MANUAL,
            'aktivitas' => 'Log rahasia kasus milik Konselor Bagas',
            'waktu' => now()->subMinutes(15),
        ]);

        $this->browse(function (Browser $browser) use ($konselor) {
            // 1-2. Login Konselor, buka /log-penanganan
            $browser->loginAs($konselor)
                ->visit('/log-penanganan')
                ->waitForText('Riwayat & Log Penanganan Kasus')
                ->assertSee('Log khusus kasus milik Konselor Demo')
                ->assertDontSee('Log rahasia kasus milik Konselor Bagas')
                ->screenshot('uat028_pbi06_log_konselor');
        });
    }
}
