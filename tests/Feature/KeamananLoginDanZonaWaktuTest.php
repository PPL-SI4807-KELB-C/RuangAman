<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PKBC-49: batas percobaan login (NFR-01, K4), akun nonaktif ditolak (K5),
 * dan zona waktu aplikasi WIB (T1).
 */
class KeamananLoginDanZonaWaktuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_akun_aktif_dapat_login(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_akun_nonaktif_ditolak_walau_kata_sandi_benar(): void
    {
        $user = User::factory()->nonaktif()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin RuangAman untuk bantuan.']);

        $this->assertGuest();
    }

    public function test_akun_nonaktif_dengan_kata_sandi_salah_mendapat_pesan_umum(): void
    {
        $user = User::factory()->nonaktif()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'salah-sandi'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_login_diblokir_setelah_lima_percobaan_gagal(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')
                ->post('/login', ['email' => $user->email, 'password' => 'salah-sandi'])
                ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        }

        // Percobaan ke-6, bahkan dengan sandi benar, tetap ditolak selama masa tunggu.
        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString('Terlalu banyak percobaan masuk', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_batas_login_dihitung_per_email(): void
    {
        $korban = User::factory()->create();
        $lain = User::factory()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => $korban->email, 'password' => 'salah-sandi']);
        }

        // Email lain dari IP yang sama tidak ikut terblokir.
        $this->post('/login', ['email' => $lain->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($lain);
    }

    public function test_zona_waktu_aplikasi_adalah_wib(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', now()->tzName);
        $this->assertSame(7 * 3600, now()->getOffset());
    }
}
