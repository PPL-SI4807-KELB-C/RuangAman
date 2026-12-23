<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Input tidak wajar dan pengiriman ganda harus ditolak dengan rapi, bukan berujung HTTP 500.
 */
class KetahananInputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function akun(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    public function test_parameter_array_pada_filter_diabaikan(): void
    {
        $kueri = http_build_query(array_fill_keys(['q', 'search', 'status', 'kategori'], ['x']));

        foreach (['/artikel', '/glosarium', '/edukasi', '/instansi-bantuan', '/pusat-bantuan'] as $halaman) {
            $this->get("{$halaman}?{$kueri}")->assertOk();
        }

        $this->actingAs($this->akun('admin@ruangaman.test'));
        foreach (['/admin/users', '/admin/artikel', '/admin/penanganan-kasus', '/log-penanganan', '/sesi-konseling'] as $halaman) {
            $this->get("{$halaman}?{$kueri}")->assertOk();
        }
    }

    public function test_filter_biasa_tetap_berfungsi(): void
    {
        $this->actingAs($this->akun('admin@ruangaman.test'))
            ->get('/admin/users?search=pelapor@ruangaman.test')
            ->assertOk()
            ->assertSee('pelapor@ruangaman.test')
            ->assertDontSee('konselor@ruangaman.test');
    }

    public function test_input_array_pada_formulir_ditolak_validasi(): void
    {
        $this->actingAs($this->akun('admin@ruangaman.test'));
        $this->post('/admin/jadwal-konseling', ['waktu_mulai' => ['x'], 'waktu_selesai' => ['x'], 'lokasi_atau_tautan' => ['x']])
            ->assertSessionHasErrors(['waktu_mulai', 'waktu_selesai', 'lokasi_atau_tautan']);
        $this->post('/sesi-konseling', ['jadwal_id' => ['x']])->assertSessionHasErrors('jadwal_id');

        $this->actingAs($this->akun('pelapor@ruangaman.test'));
        $this->delete('/profil-pelapor', ['password' => ['x']])->assertSessionHasErrors('password');
    }

    public function test_catatan_sesi_terlalu_panjang_ditolak_validasi(): void
    {
        $this->actingAs($this->akun('admin@ruangaman.test'))
            ->post('/sesi-konseling', ['catatan' => str_repeat('a', 10001), 'hasil' => str_repeat('a', 10001)])
            ->assertSessionHasErrors(['catatan', 'hasil']);
    }

    public function test_pendaftaran_yang_terkirim_dua_kali_diarahkan_ke_login(): void
    {
        // Tiru permintaan pertama yang selesai tersimpan tepat setelah validasi permintaan kedua.
        $sekali = true;
        User::creating(function (User $user) use (&$sekali) {
            if ($sekali) {
                $sekali = false;
                DB::table('users')->insert([
                    'role_id' => $user->role_id,
                    'nama_tampilan' => $user->nama_tampilan,
                    'email' => $user->email,
                    'password_hash' => 'x',
                    'status' => 'aktif',
                ]);
            }
        });

        $this->post('/register', [
            'email' => 'ganda@example.com',
            'alias' => 'Alias Ganda',
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
