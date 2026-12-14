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

    public function test_uat_061_tombol_keluar_cepat_quick_exit(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->resize(1440, 900)
                ->logout();

            // 1. Buka halaman mana pun lalu klik tombol Keluar Cepat
            $browser->visit('/')
                ->assertSee('Keluar cepat')
                ->click('button[aria-label*="Keluar cepat"]')
                ->waitUntil("window.location.hostname.includes('google.com')", 15);

            $hostAfterClick = $browser->script('return window.location.hostname;')[0] ?? '';
            $this->assertStringContainsString('google.com', (string) $hostAfterClick);
            $browser->screenshot('uat061_quick_exit_klik');

            // 2. Ulangi dengan menekan Esc dua kali
            $browser->visit('/')
                ->assertSee('Keluar cepat');

            $browser->driver->getKeyboard()->sendKeys(WebDriverKeys::ESCAPE);
            $browser->pause(150);
            $browser->driver->getKeyboard()->sendKeys(WebDriverKeys::ESCAPE);

            $browser->waitUntil("window.location.hostname.includes('google.com')", 15);

            $hostAfterEsc = $browser->script('return window.location.hostname;')[0] ?? '';
            $this->assertStringContainsString('google.com', (string) $hostAfterEsc);
            $browser->screenshot('uat061_quick_exit_esc');
        });
    }

    public function test_uat_062_header_responsif_1440px_dan_360px(): void
    {
        $admin = User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin) {
            // 1. Buka halaman Admin di lebar 1440 px
            $browser->loginAs($admin)
                ->resize(1440, 900)
                ->visit('/admin/artikel')
                ->assertSee('Ruang Admin')
                ->assertSee('Keluar cepat')
                ->screenshot('uat062_header_1440px');

            $cek1440 = $browser->script(<<<'JS'
                const vw = window.innerWidth;
                const docOverflow = document.documentElement.scrollWidth > vw;
                const quickExit = document.querySelector('header button[aria-label*="Keluar cepat"]');
                const qeRect = quickExit ? quickExit.getBoundingClientRect() : null;
                const topNavItems = Array.from(
                    document.querySelectorAll('header nav[aria-label="Navigasi utama"] > a, header nav[aria-label="Navigasi utama"] > div > button')
                ).map((el) => {
                    const r = el.getBoundingClientRect();
                    return { text: el.innerText.trim(), left: Math.round(r.left), right: Math.round(r.right), width: Math.round(r.width) };
                });
                const clippedNav = topNavItems.filter((l) => l.width === 0 || l.left < 0 || l.right > vw);
                return {
                    vw,
                    scrollWidth: document.documentElement.scrollWidth,
                    docOverflow,
                    qeVisible: Boolean(qeRect && qeRect.width > 0 && qeRect.height > 0 && qeRect.left >= 0 && qeRect.right <= vw),
                    qeLeft: qeRect ? Math.round(qeRect.left) : null,
                    qeRight: qeRect ? Math.round(qeRect.right) : null,
                    clippedNav,
                };
            JS)[0];

            // 2. Ulangi di lebar 360 px dan cek tombol Keluar Cepat serta menu
            $browser->resize(360, 800)
                ->visit('/admin/artikel')
                ->assertSee('Keluar cepat')
                ->screenshot('uat062_header_360px');

            $cek360 = $browser->script(<<<'JS'
                const vw = window.innerWidth;
                const docOverflow = document.documentElement.scrollWidth > vw;
                const quickExit = document.querySelector('header button[aria-label*="Keluar cepat"]');
                const qeRect = quickExit ? quickExit.getBoundingClientRect() : null;
                const menuBtn = document.querySelector('header button[aria-label="Buka menu"]');
                const menuRect = menuBtn ? menuBtn.getBoundingClientRect() : null;
                return {
                    vw,
                    scrollWidth: document.documentElement.scrollWidth,
                    docOverflow,
                    qeVisible: Boolean(qeRect && qeRect.width > 0 && qeRect.height > 0 && qeRect.left >= 0 && qeRect.right <= vw),
                    qeLeft: qeRect ? Math.round(qeRect.left) : null,
                    qeRight: qeRect ? Math.round(qeRect.right) : null,
                    menuVisible: Boolean(menuRect && menuRect.width > 0 && menuRect.height > 0 && menuRect.left >= 0 && menuRect.right <= vw),
                    menuRight: menuRect ? Math.round(menuRect.right) : null,
                };
            JS)[0];

            // Buka menu mobile di 360 px untuk mengecek menu tampil
            $browser->click('header button[aria-label="Buka menu"]')
                ->waitForText('Artikel Edukasi')
                ->screenshot('uat062_header_360px_menu');

            $this->assertTrue(
                $cek1440['qeVisible'] && ! $cek1440['docOverflow'] && empty($cek1440['clippedNav']),
                'Header di 1440px terpotong / horizontal overflow: '.json_encode($cek1440).' | Hasil 360px: '.json_encode($cek360)
            );
            $this->assertTrue(
                $cek360['qeVisible'] && $cek360['menuVisible'] && ! $cek360['docOverflow'],
                'Header di 360px terpotong / horizontal overflow: '.json_encode($cek360)
            );
        });
    }

    public function test_uat_063_waktu_ditampilkan_dalam_wib(): void
    {
        $pelapor = User::query()->where('email', 'pelapor@ruangaman.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();

        $kegiatan = KegiatanEdukasi::query()
            ->where('status', KegiatanEdukasi::STATUS_TAYANG)
            ->orderBy('kegiatan_id')
            ->firstOrFail();

        $this->browse(function (Browser $browser) use ($pelapor, $admin, $kegiatan) {
            // 1. Pelapor mendaftar kegiatan pada jam lokal saat ini (WIB)
            $waktuDaftarWib = Carbon::now('Asia/Jakarta');

            $browser->resize(1440, 900)
                ->loginAs($pelapor)
                ->visit('/edukasi/'.$kegiatan->kegiatan_id)
                ->assertSee($kegiatan->judul)
                ->press('Daftar sekarang')
                ->waitForText('Ya, Daftar Sekarang')
                ->press('Ya, Daftar Sekarang')
                ->waitForText('Status pendaftaran Anda')
                ->screenshot('uat063_pendaftaran_kegiatan');

            $waktuSelesaiWib = Carbon::now('Asia/Jakarta');

            // 2. Bandingkan jam tercatat pendaftaran pada tampilan aplikasi dengan jam lokal WIB
            $browser->loginAs($admin)
                ->visit('/admin/kegiatan-edukasi/'.$kegiatan->kegiatan_id)
                ->assertSee($kegiatan->judul)
                ->screenshot('uat063_waktu_tercatat_wib');

            $teksHalaman = (string) ($browser->script('return document.body.innerText;')[0] ?? '');
            $jamDiharapkan = array_values(array_unique([
                $waktuDaftarWib->format('H:i').' WIB',
                $waktuSelesaiWib->format('H:i').' WIB',
            ]));

            $cocokWib = false;
            foreach ($jamDiharapkan as $jam) {
                if (str_contains($teksHalaman, $jam)) {
                    $cocokWib = true;
                    break;
                }
            }

            $jamTercatat = preg_match('/\d{2}\s+\w+\s+\d{4},\s+\d{2}:\d{2}\s+WIB/', $teksHalaman, $m) ? $m[0] : 'tidak ditemukan';

            $this->assertTrue(
                $cocokWib,
                sprintf(
                    'Jam pendaftaran tercatat tidak sesuai jam lokal WIB. Diharapkan: %s, aktual tampil di halaman: %s (config app.timezone=%s).',
                    implode(' atau ', $jamDiharapkan),
                    $jamTercatat,
                    config('app.timezone')
                )
            );
        });
    }
}
