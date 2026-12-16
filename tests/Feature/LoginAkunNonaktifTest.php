<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UAT-005: akun berstatus nonaktif ditolak saat login.
 */
class LoginAkunNonaktifTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function buatAkun(string $status): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('nama_role', 'Pelapor')->value('role_id'),
            'nama_tampilan' => 'Akun Uji',
            'email' => "uji.{$status}@ruangaman.test",
            'password_hash' => 'Rahasia123!',
            'status' => $status,
        ]);
    }

    public function test_akun_nonaktif_dengan_password_benar_ditolak_dengan_pesan_tidak_aktif(): void
    {
        $akun = $this->buatAkun('nonaktif');

        $this->from(route('login'))
            ->post('/login', ['email' => $akun->email, 'password' => 'Rahasia123!'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Akun Anda sedang tidak aktif. Hubungi Admin Kasus untuk mengaktifkannya kembali.']);

        $this->assertGuest();
    }

    public function test_akun_nonaktif_dengan_password_salah_hanya_mendapat_pesan_umum(): void
    {
        $akun = $this->buatAkun('nonaktif');

        $this->from(route('login'))
            ->post('/login', ['email' => $akun->email, 'password' => 'salah-total'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_akun_aktif_tetap_bisa_login(): void
    {
        $akun = $this->buatAkun('aktif');

        $this->post('/login', ['email' => $akun->email, 'password' => 'Rahasia123!'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($akun);
    }

    public function test_akun_seeder_aktif_tidak_terpengaruh(): void
    {
        $this->post('/login', ['email' => 'admin@ruangaman.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }
}
