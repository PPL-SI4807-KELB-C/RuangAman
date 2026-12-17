<?php

namespace Tests\Browser;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Cross testing PIC Fauzi terhadap Fondasi Auth (PKBC-7) milik Ghalib.
 * Partisi pengujian mengikuti tab UAT Test Cases: UAT-001 s.d. UAT-007.
 *  - data registrasi valid -> akun Pelapor dan profil alias terbentuk
 *  - kredensial benar per peran -> dashboard sesuai peran
 *  - peran tidak berhak membuka halaman Admin/Konselor -> ditolak (403)
 *  - percobaan login gagal berulang -> diblokir sementara (NFR-01)
 *  - akun berstatus nonaktif -> login ditolak
 *  - lupa password dan manajemen akun oleh Admin (FR-07) -> fitur tersedia
 * Data uji memakai DatabaseSeeder pada SQLite khusus Dusk (password seeder: "password").
 */
class FondasiAuthTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected $seed = true;

    /**
     * Login lewat formulir /login, bukan loginAs, karena yang diuji adalah proses login itu sendiri.
     * Penanda di window hilang saat halaman berganti, jadi test menunggu sampai formulir benar-benar
     * terkirim dan halaman hasilnya dimuat. Kalau formulir tidak terkirim, test gagal (bukan lulus palsu).
     */
    private function loginLewatForm(Browser $browser, string $email, string $password): Browser
    {
        $browser->visit('/login')
            ->waitFor('input[name=email]')
            ->type('email', $email)
            ->type('password', $password)
            ->script('window.__belumTerkirim = true;');

        return $browser->press('Masuk')
            ->waitUntil('! window.__belumTerkirim && document.readyState === "complete"', 10);
    }

    public function test_uat_001_registrasi_pelapor_baru_dengan_alias(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/register')
                ->type('alias', 'Senja Uji UAT')
                ->type('email', 'uat.pelapor1@ruangaman.test')
                ->type('password', 'Rahasia123!')
                ->type('password_confirmation', 'Rahasia123!')
                ->screenshot('uat001_form_registrasi')
                ->press('Daftar akun pelapor')
                ->waitForLocation('/dashboard')
                ->assertSee('Akun berhasil dibuat')
                ->assertSee('Dashboard Pelapor')
                ->screenshot('uat001_dashboard_pelapor');
        });

        $user = User::query()->where('email', 'uat.pelapor1@ruangaman.test')->firstOrFail();
        $this->assertSame('Pelapor', Role::query()->whereKey($user->role_id)->value('nama_role'));
        $this->assertSame('aktif', $user->status);
        $this->assertSame('Senja Uji UAT', DB::table('profil_pelapor')->where('user_id', $user->user_id)->value('alias'));
    }

    public function test_uat_002_login_tiga_peran_ke_dashboard_masing_masing(): void
    {
        $akun = [
            'admin@ruangaman.test' => 'Dashboard Admin Kasus',
            'konselor@ruangaman.test' => 'Dashboard Konselor',
            'pelapor@ruangaman.test' => 'Dashboard Pelapor',
        ];

        // Satu browser baru per peran (seperti tiga orang berbeda). Browser utama Dusk dipakai ulang
        // antar-test, dan pengelola kata sandi Chrome-nya menahan ketikan setelah beberapa login berhasil.
        $this->browse(function (Browser $utama, Browser $admin, Browser $konselor, Browser $pelapor) use ($akun) {
            $browsers = array_combine(array_keys($akun), [$admin, $konselor, $pelapor]);
            foreach ($akun as $email => $judulDashboard) {
                $this->loginLewatForm($browsers[$email], $email, 'password')
                    ->waitForLocation('/dashboard')
                    ->assertSee('Selamat datang kembali.')
                    ->assertSee($judulDashboard)
                    ->screenshot('uat002_'.strtok($email, '@'));
            }
        });
    }

    public function test_uat_003_pelapor_ditolak_membuka_halaman_admin_dan_konselor(): void
    {
        $pelapor = User::query()->where('email', 'pelapor@ruangaman.test')->firstOrFail();

        $this->browse(function (Browser $browser) use ($pelapor) {
            $browser->loginAs($pelapor)
                ->visit('/admin/artikel')
                ->assertSee('Akses ditolak')
                ->assertDontSee('Manajemen Artikel')
                ->screenshot('uat003_admin_artikel_ditolak')
                ->visit('/konselor/jadwal')
                ->assertSee('Akses ditolak')
                ->screenshot('uat003_konselor_jadwal_ditolak');
        });
    }

    public function test_uat_004_batas_percobaan_login(): void
    {
        // Browser baru yang bersih: belum ada kata sandi tersimpan di pengelola kata sandi Chrome.
        $this->browse(function (Browser $utama, Browser $browser) {
            for ($i = 1; $i <= 8; $i++) {
                $this->loginLewatForm($browser, 'pelapor@ruangaman.test', 'password-salah');
            }
            $browser->screenshot('uat004_setelah_8_gagal');

            // Percobaan ke-9 dengan kata sandi BENAR: ekspektasinya tetap diblokir sementara.
            $this->loginLewatForm($browser, 'pelapor@ruangaman.test', 'password')
                ->screenshot('uat004_percobaan_ke_9')
                ->assertPathIs('/login')
                ->assertDontSee('Dashboard Pelapor');
        });
    }

    public function test_uat_005_akun_nonaktif_ditolak_saat_login(): void
    {
        User::query()->create([
            'role_id' => Role::query()->where('nama_role', 'Pelapor')->value('role_id'),
            'nama_tampilan' => 'Akun Nonaktif UAT',
            'email' => 'uat.nonaktif@ruangaman.test',
            'password_hash' => 'Rahasia123!',
            'status' => 'nonaktif',
        ]);

        $this->browse(function (Browser $utama, Browser $browser) {
            $this->loginLewatForm($browser, 'uat.nonaktif@ruangaman.test', 'Rahasia123!')
                ->screenshot('uat005_login_akun_nonaktif')
                ->assertPathIs('/login')
                ->assertDontSee('Dashboard Pelapor');
        });
    }

    public function test_uat_006_reset_password_lewat_lupa_password(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()->visit('/login')->screenshot('uat006_halaman_login');
        });

        $this->assertTrue(Route::has('password.request'), 'Route Lupa Password (password.request) belum terdaftar.');
        $this->assertTrue(Route::has('password.reset'), 'Route reset password (password.reset) belum terdaftar.');

        $this->browse(function (Browser $browser) {
            $browser->visit('/login')->assertSee('Lupa');
        });
    }

    public function test_uat_007_admin_membuat_akun_konselor(): void
    {
        $admin = User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)->visit('/dashboard')->screenshot('uat007_dashboard_admin');
        });

        /** @var Collection<int, string> $routeAkun */
        $routeAkun = collect(Route::getRoutes()->getRoutesByName())
            ->keys()
            ->filter(fn (string $nama) => preg_match('/^admin\.(users|user|pengguna|akun)\.(create|store)$/', $nama));

        $this->assertNotEmpty($routeAkun->all(), 'Tidak ada route Admin untuk membuat akun pengguna (FR-07).');
    }
}
