<?php

namespace Tests\Browser;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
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
 *  - lupa password -> tautan reset terkirim, kata sandi baru dipakai, kata sandi lama ditolak
 *  - Admin membuat akun Konselor (FR-07) -> akun baru bisa login ke dashboard Konselor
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

    /**
     * Membuat akun uji sendiri supaya akun seeder tidak ikut terblokir oleh pembatas percobaan login.
     * Pembatas login disimpan di cache file, yang tidak ikut terhapus saat database diulang, jadi kuncinya
     * (email|IP, sama dengan AuthController) dibersihkan dulu agar sisa run sebelumnya tidak memengaruhi test.
     */
    private function buatAkunUji(string $email, string $peran, string $status = 'aktif'): User
    {
        RateLimiter::clear(Str::lower($email).'|127.0.0.1');

        return User::query()->create([
            'role_id' => Role::query()->where('nama_role', $peran)->value('role_id'),
            'nama_tampilan' => 'Akun Uji '.strtok($email, '@'),
            'email' => $email,
            'password_hash' => 'Rahasia123!',
            'status' => $status,
        ]);
    }

    public function test_uat_004_batas_percobaan_login(): void
    {
        $this->buatAkunUji('uat.batas@ruangaman.test', 'Pelapor');

        // Browser baru yang bersih: belum ada kata sandi tersimpan di pengelola kata sandi Chrome.
        $this->browse(function (Browser $utama, Browser $browser) {
            for ($i = 1; $i <= 5; $i++) {
                $this->loginLewatForm($browser, 'uat.batas@ruangaman.test', 'password-salah')
                    ->assertPathIs('/login')
                    ->assertSee('Email atau kata sandi salah.');
            }
            $browser->screenshot('uat004_setelah_5_gagal');

            // Percobaan ke-6 dengan kata sandi BENAR: harus tetap diblokir sementara dengan pesan peringatan.
            $this->loginLewatForm($browser, 'uat.batas@ruangaman.test', 'Rahasia123!')
                ->screenshot('uat004_percobaan_ke_6_diblokir')
                ->assertPathIs('/login')
                ->assertSee('Terlalu banyak percobaan masuk')
                ->assertDontSee('Dashboard Pelapor');
        });

        RateLimiter::clear('uat.batas@ruangaman.test|127.0.0.1');
    }

    public function test_uat_005_akun_nonaktif_ditolak_saat_login(): void
    {
        $this->buatAkunUji('uat.nonaktif@ruangaman.test', 'Pelapor', 'nonaktif');

        $this->browse(function (Browser $utama, Browser $browser) {
            $this->loginLewatForm($browser, 'uat.nonaktif@ruangaman.test', 'Rahasia123!')
                ->screenshot('uat005_login_akun_nonaktif')
                ->assertPathIs('/login')
                ->assertSee('Akun Anda sedang tidak aktif')
                ->assertDontSee('Dashboard Pelapor');
        });
    }

    public function test_uat_006_reset_password_lewat_lupa_password(): void
    {
        $akun = $this->buatAkunUji('uat.lupa@ruangaman.test', 'Pelapor');
        $log = storage_path('logs/laravel.log');
        $ukuranLogAwal = is_file($log) ? filesize($log) : 0;

        // Browser berbeda per langkah login supaya pengelola kata sandi Chrome tidak menahan ketikan.
        $this->browse(function (Browser $utama, Browser $browser, Browser $sandiLama, Browser $sandiBaru) use ($log, $ukuranLogAwal) {
            $browser->visit('/login')
                ->waitForText('Lupa kata sandi?')
                ->screenshot('uat006_tautan_lupa_password')
                ->clickLink('Lupa kata sandi?')
                ->waitForLocation('/lupa-password')
                ->type('email', 'uat.lupa@ruangaman.test')
                ->press('Kirim tautan atur ulang')
                ->waitForText('tautan untuk mengatur ulang kata sandi sudah kami kirim')
                ->screenshot('uat006_tautan_terkirim');

            // MAIL_MAILER=log: email reset ditulis ke laravel.log. Ambil tautannya dari email itu.
            clearstatcache();
            $email = quoted_printable_decode((string) file_get_contents($log, false, null, $ukuranLogAwal));
            $this->assertStringContainsString('Atur ulang kata sandi RuangAman', $email, 'Email reset tidak terkirim.');
            $this->assertMatchesRegularExpression('#/reset-password/([A-Za-z0-9]+)\?email=#', $email);
            preg_match_all('#/reset-password/([A-Za-z0-9]+)\?email=#', $email, $cocok);
            $token = end($cocok[1]);

            $browser->visit('/reset-password/'.$token.'?email='.urlencode('uat.lupa@ruangaman.test'))
                ->waitForText('Atur ulang kata sandi')
                ->type('password', 'SandiBaru456')
                ->type('password_confirmation', 'SandiBaru456')
                ->press('Simpan kata sandi baru')
                ->waitForLocation('/login')
                ->assertSee('Kata sandi berhasil diubah')
                ->screenshot('uat006_kata_sandi_diubah');

            $this->loginLewatForm($sandiLama, 'uat.lupa@ruangaman.test', 'Rahasia123!')
                ->assertPathIs('/login')
                ->assertSee('Email atau kata sandi salah.');

            $this->loginLewatForm($sandiBaru, 'uat.lupa@ruangaman.test', 'SandiBaru456')
                ->waitForLocation('/dashboard')
                ->assertSee('Dashboard Pelapor')
                ->screenshot('uat006_login_kata_sandi_baru');
        });

        $this->assertTrue(Hash::check('SandiBaru456', $akun->fresh()->password_hash));
    }

    public function test_uat_007_admin_membuat_akun_konselor(): void
    {
        $admin = User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();
        $roleKonselor = Role::query()->where('nama_role', 'Konselor')->value('role_id');
        RateLimiter::clear('uat.konselor@ruangaman.test|127.0.0.1');

        $this->browse(function (Browser $adminBrowser, Browser $konselorBrowser) use ($admin, $roleKonselor) {
            $adminBrowser->loginAs($admin)
                ->visit('/admin/users')
                ->assertSee('Akun Pengguna')
                ->clickLink('Tambah Akun')
                ->waitForLocation('/admin/users/create')
                ->type('nama_tampilan', 'Konselor Uji UAT')
                ->type('email', 'uat.konselor@ruangaman.test')
                ->select('role_id', (string) $roleKonselor)
                ->select('status', 'aktif')
                ->type('password', 'Konselor123')
                ->type('password_confirmation', 'Konselor123')
                ->screenshot('uat007_form_tambah_akun')
                ->press('Simpan Akun')
                ->waitForLocation('/admin/users')
                ->assertSee('Akun Konselor Uji UAT berhasil dibuat')
                ->screenshot('uat007_akun_dibuat');

            // Akun baru login lewat formulir di browser baru (orang yang berbeda dari Admin).
            $this->loginLewatForm($konselorBrowser, 'uat.konselor@ruangaman.test', 'Konselor123')
                ->waitForLocation('/dashboard')
                ->assertSee('Dashboard Konselor')
                ->screenshot('uat007_login_konselor_baru');
        });

        $akunBaru = User::query()->where('email', 'uat.konselor@ruangaman.test')->firstOrFail();
        $this->assertSame((int) $roleKonselor, (int) $akunBaru->role_id);
        $this->assertSame('aktif', $akunBaru->status);
    }
}
