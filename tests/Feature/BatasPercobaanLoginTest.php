<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * NFR-01: login diblokir sementara setelah 5 kali gagal berturut-turut (UAT-004).
 */
class BatasPercobaanLoginTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'pelapor@ruangaman.test';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        RateLimiter::clear(strtolower(self::EMAIL).'|127.0.0.1');
    }

    private function gagalLogin(int $kali): void
    {
        for ($i = 0; $i < $kali; $i++) {
            $this->from(route('login'))
                ->post('/login', ['email' => self::EMAIL, 'password' => 'password-salah'])
                ->assertSessionHasErrors('email');
        }
    }

    public function test_lima_kali_gagal_lalu_percobaan_keenam_diblokir(): void
    {
        $this->gagalLogin(5);

        $this->from(route('login'))
            ->post('/login', ['email' => self::EMAIL, 'password' => 'password-salah'])
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString('Terlalu banyak percobaan masuk', session('errors')->first('email'));
    }

    public function test_percobaan_berikutnya_diblokir_walau_password_benar(): void
    {
        $this->gagalLogin(8);

        $response = $this->from(route('login'))
            ->post('/login', ['email' => self::EMAIL, 'password' => 'password']);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            session('errors')->first('email')
        );
    }

    public function test_login_berhasil_sebelum_batas_menghapus_hitungan_gagal(): void
    {
        $this->gagalLogin(4);

        $this->post('/login', ['email' => self::EMAIL, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $this->post('/logout');
        $this->gagalLogin(4);
    }

    public function test_pembatasan_berlaku_per_email_sehingga_akun_lain_tidak_terdampak(): void
    {
        $this->gagalLogin(6);

        $this->post('/login', ['email' => 'konselor@ruangaman.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }
}
