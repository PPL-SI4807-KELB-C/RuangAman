<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) untuk Fondasi Bersama PKBC-7.
 * Partisi input login:
 *  - kredensial benar  -> masuk ke /dashboard
 *  - kata sandi salah  -> tetap di /login dengan pesan galat
 *  - peran tidak berhak membuka halaman Admin -> ditolak (403)
 * Data uji memakai akun dari DatabaseSeeder (password: "password").
 */
class AutentikasiTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Jalankan DatabaseSeeder setelah migrasi agar akun uji tersedia. */
    protected $seed = true;

    public function testLoginAdminBerhasil(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', 'admin@ruangaman.test')
                ->type('password', 'password')
                ->press('Masuk')
                ->assertPathIs('/dashboard')
                ->assertSee('Selamat datang kembali.');
        });
    }

    public function testLoginKataSandiSalah(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', 'pelapor@ruangaman.test')
                ->type('password', 'kata-sandi-salah')
                ->press('Masuk')
                ->assertPathIs('/login')
                ->assertSee('Email atau kata sandi salah.');
        });
    }

    public function testPelaporDitolakMembukaHalamanAdmin(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', 'pelapor@ruangaman.test')
                ->type('password', 'password')
                ->press('Masuk')
                ->assertPathIs('/dashboard')
                ->visit('/admin/artikel')
                ->assertSee('Akses ditolak');
        });
    }
}
