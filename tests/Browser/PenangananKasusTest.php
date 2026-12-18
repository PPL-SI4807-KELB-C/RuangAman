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
}
