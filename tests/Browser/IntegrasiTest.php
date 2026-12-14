<?php

namespace Tests\Browser;

use App\Models\KegiatanEdukasi;
use App\Models\User;
use Carbon\Carbon;
use Facebook\WebDriver\WebDriverKeys;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) untuk Integrasi Bersama (PKBC-8).
 * Partisi pengujian mengikuti UAT Test Cases (UAT-060 s.d. UAT-063):
 *  - UAT-060: Login Admin Kasus, Konselor, dan Pelapor bergantian lalu buka /dashboard
 *    untuk memastikan statistik sesuai peran tampil tanpa error.
 *  - UAT-061: Pengguna publik memicu tombol Keluar Cepat dengan klik dan dengan menekan
 *    Esc dua kali; halaman langsung dialihkan ke google.com.
 *  - UAT-062: Admin Kasus membuka halaman Admin di viewport 1440 px dan 360 px untuk
 *    memastikan semua menu dan tombol Keluar Cepat terlihat tanpa terpotong.
 *  - UAT-063: Pelapor mendaftar kegiatan pada jam lokal WIB, lalu jam tercatat pada
 *    aplikasi dibandingkan dengan jam lokal WIB.
 * Data uji memakai akun dan seeder dari DatabaseSeeder (SQLite khusus Dusk).
 */
class IntegrasiTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Jalankan DatabaseSeeder setelah migrasi agar akun, laporan, jadwal, dan kegiatan uji tersedia. */
    protected $seed = true;

    public function test_uat_060_dashboard_statistik_tiga_peran(): void
    {
        $admin = User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();
        $konselor = User::query()->where('email', 'konselor@ruangaman.test')->firstOrFail();
        $pelapor = User::query()->where('email', 'pelapor@ruangaman.test')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $konselor, $pelapor) {
            // 1. Admin Kasus -> /dashboard
            $browser->resize(1440, 900)
                ->loginAs($admin)
                ->visit('/dashboard')
                ->assertSee('Dashboard Admin Kasus')
                ->assertSee('JUMLAH LAPORAN PER STATUS')
                ->assertSee('AKTIVITAS KONSELING PER BULAN')
                ->assertSee('Pending')
                ->assertSee('Proses')
                ->assertSee('Selesai')
                ->screenshot('uat060_dashboard_admin');

            // 2. Konselor -> /dashboard
            $browser->loginAs($konselor)
                ->visit('/dashboard')
                ->assertSee('Dashboard Konselor')
                ->assertSee('KASUS DITUGASKAN')
                ->assertSee('JADWAL KONSELING')
                ->assertSee('AKTIVITAS TERCATAT')
                ->screenshot('uat060_dashboard_konselor');

            // 3. Pelapor -> /dashboard
            $browser->loginAs($pelapor)
                ->visit('/dashboard')
                ->assertSee('Dashboard Pelapor')
                ->assertSee('LAPORAN SAYA')
                ->assertSee('SEDANG DIPROSES')
                ->assertSee('JADWAL KONSELING')
                ->assertSee('BELUM DIBACA')
                ->screenshot('uat060_dashboard_pelapor');
        });
    }
}
