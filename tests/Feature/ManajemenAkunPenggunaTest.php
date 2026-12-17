<?php

namespace Tests\Feature;

use App\Models\Konselor;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UAT-007 / FR-07: Admin Kasus mengelola akun pengguna.
 */
class ManajemenAkunPenggunaTest extends TestCase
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

    private function roleId(string $nama): int
    {
        return (int) Role::query()->where('nama_role', $nama)->value('role_id');
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'nama_tampilan' => 'Konselor Baru',
            'email' => 'konselor.baru@ruangaman.test',
            'role_id' => $this->roleId('Konselor'),
            'status' => 'aktif',
            'password' => 'RahasiaBaru1',
            'password_confirmation' => 'RahasiaBaru1',
        ], $ubah);
    }

    public function test_hanya_admin_kasus_yang_bisa_membuka_manajemen_akun(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));

        $this->actingAs($this->akun('pelapor@ruangaman.test'))->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->akun('konselor@ruangaman.test'))->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($this->akun('konselor@ruangaman.test'))->post(route('admin.users.store'), $this->dataValid())->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'konselor.baru@ruangaman.test']);
    }

    public function test_admin_melihat_daftar_akun_dan_bisa_mencari_dan_memfilter(): void
    {
        $admin = $this->akun('admin@ruangaman.test');

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('pelapor@ruangaman.test')
            ->assertSee('konselor@ruangaman.test');

        $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'konselor@']))
            ->assertOk()
            ->assertSee('konselor@ruangaman.test')
            ->assertDontSee('pelapor@ruangaman.test');

        $this->actingAs($admin)->get(route('admin.users.index', ['role_id' => $this->roleId('Pelapor')]))
            ->assertOk()
            ->assertSee('pelapor@ruangaman.test')
            ->assertDontSee('konselor@ruangaman.test');
    }

    public function test_menu_akun_pengguna_tampil_untuk_admin(): void
    {
        $this->actingAs($this->akun('admin@ruangaman.test'))->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee(route('admin.users.index'), false)
            ->assertSee('Akun Pengguna');
    }

    public function test_admin_membuat_akun_konselor_yang_langsung_bisa_login(): void
    {
        $this->actingAs($this->akun('admin@ruangaman.test'))
            ->post(route('admin.users.store'), $this->dataValid())
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $baru = $this->akun('konselor.baru@ruangaman.test');
        $this->assertSame('Konselor', $baru->role->nama_role);
        $this->assertSame('aktif', $baru->status);
        $this->assertNotSame('RahasiaBaru1', $baru->password_hash);

        auth()->logout();
        $this->post('/login', ['email' => 'konselor.baru@ruangaman.test', 'password' => 'RahasiaBaru1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($baru);
    }

    public function test_akun_konselor_baru_muncul_sebagai_pilihan_di_form_data_konselor(): void
    {
        $admin = $this->akun('admin@ruangaman.test');
        $this->actingAs($admin)->post(route('admin.users.store'), $this->dataValid(['nama_tampilan' => 'Konselor Pilihan']));

        $this->actingAs($admin)->get(route('admin.konselor.create'))
            ->assertOk()
            ->assertSee('Konselor Pilihan');
    }

    public function test_pembuatan_akun_menolak_data_tidak_valid(): void
    {
        $admin = $this->akun('admin@ruangaman.test');

        $this->actingAs($admin)->post(route('admin.users.store'), $this->dataValid(['email' => 'admin@ruangaman.test']))
            ->assertSessionHasErrors('email');
        $this->actingAs($admin)->post(route('admin.users.store'), $this->dataValid(['password' => 'pendek', 'password_confirmation' => 'pendek']))
            ->assertSessionHasErrors('password');
        $this->actingAs($admin)->post(route('admin.users.store'), $this->dataValid(['password_confirmation' => 'Beda12345']))
            ->assertSessionHasErrors('password');
        $this->actingAs($admin)->post(route('admin.users.store'), $this->dataValid(['role_id' => 9999]))
            ->assertSessionHasErrors('role_id');
        $this->actingAs($admin)->post(route('admin.users.store'), $this->dataValid(['status' => 'beku']))
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)->post(route('admin.users.store'), $this->dataValid(['nama_tampilan' => '']))
            ->assertSessionHasErrors('nama_tampilan');
    }

    public function test_admin_menonaktifkan_akun_lalu_akun_tidak_bisa_login(): void
    {
        $admin = $this->akun('admin@ruangaman.test');
        $pelapor = $this->akun('pelapor@ruangaman.test');

        $this->actingAs($admin)->put(route('admin.users.update', $pelapor), [
            'nama_tampilan' => $pelapor->nama_tampilan,
            'email' => $pelapor->email,
            'role_id' => $pelapor->role_id,
            'status' => 'nonaktif',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('nonaktif', $pelapor->fresh()->status);

        auth()->logout();
        $this->post('/login', ['email' => $pelapor->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_mengatur_ulang_kata_sandi_dan_kosong_berarti_tidak_diubah(): void
    {
        $admin = $this->akun('admin@ruangaman.test');
        $pelapor = $this->akun('pelapor@ruangaman.test');
        $dasar = ['nama_tampilan' => 'Nama Diubah', 'email' => $pelapor->email, 'role_id' => $pelapor->role_id, 'status' => 'aktif'];

        $this->actingAs($admin)->put(route('admin.users.update', $pelapor), $dasar)->assertRedirect(route('admin.users.index'));
        $this->assertSame('Nama Diubah', $pelapor->fresh()->nama_tampilan);

        auth()->logout();
        $this->post('/login', ['email' => $pelapor->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        auth()->logout();

        $this->actingAs($admin)->put(route('admin.users.update', $pelapor), $dasar + ['password' => 'SandiReset99', 'password_confirmation' => 'SandiReset99'])
            ->assertRedirect(route('admin.users.index'));

        auth()->logout();
        $this->post('/login', ['email' => $pelapor->email, 'password' => 'SandiReset99'])->assertRedirect(route('dashboard'));
    }

    public function test_admin_mengubah_peran_akun_pelapor_menjadi_konselor(): void
    {
        $admin = $this->akun('admin@ruangaman.test');
        $pelapor = $this->akun('pelapor@ruangaman.test');

        $this->actingAs($admin)->put(route('admin.users.update', $pelapor), [
            'nama_tampilan' => $pelapor->nama_tampilan,
            'email' => $pelapor->email,
            'role_id' => $this->roleId('Konselor'),
            'status' => 'aktif',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('Konselor', $pelapor->fresh()->role->nama_role);
    }

    public function test_admin_tidak_bisa_mengubah_peran_atau_menonaktifkan_akun_sendiri(): void
    {
        $admin = $this->akun('admin@ruangaman.test');

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'nama_tampilan' => $admin->nama_tampilan,
            'email' => $admin->email,
            'role_id' => $this->roleId('Pelapor'),
            'status' => 'nonaktif',
        ])->assertSessionHasErrors(['role_id', 'status']);

        $admin->refresh();
        $this->assertSame('Admin Kasus', $admin->role->nama_role);
        $this->assertSame('aktif', $admin->status);
    }

    public function test_peran_akun_dengan_profil_konselor_tidak_bisa_diubah(): void
    {
        $admin = $this->akun('admin@ruangaman.test');
        $konselorUser = $this->akun('konselor@ruangaman.test');

        if (! Konselor::query()->where('user_id', $konselorUser->user_id)->exists()) {
            $this->markTestSkipped('Seeder tidak membuat profil konselor untuk akun ini.');
        }

        $this->actingAs($admin)->put(route('admin.users.update', $konselorUser), [
            'nama_tampilan' => $konselorUser->nama_tampilan,
            'email' => $konselorUser->email,
            'role_id' => $this->roleId('Pelapor'),
            'status' => 'aktif',
        ])->assertSessionHasErrors('role_id');

        $this->assertSame('Konselor', $konselorUser->fresh()->role->nama_role);
    }

    public function test_email_boleh_tetap_sama_saat_mengubah_akun_sendiri_tetapi_tidak_boleh_sama_dengan_akun_lain(): void
    {
        $admin = $this->akun('admin@ruangaman.test');
        $pelapor = $this->akun('pelapor@ruangaman.test');
        $dasar = ['nama_tampilan' => 'X', 'role_id' => $pelapor->role_id, 'status' => 'aktif'];

        $this->actingAs($admin)->put(route('admin.users.update', $pelapor), $dasar + ['email' => $pelapor->email])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.users.update', $pelapor), $dasar + ['email' => 'admin@ruangaman.test'])
            ->assertSessionHasErrors('email');
    }

    public function test_form_ubah_tampil_dan_tidak_membocorkan_hash_kata_sandi(): void
    {
        $admin = $this->akun('admin@ruangaman.test');
        $pelapor = $this->akun('pelapor@ruangaman.test');

        $this->actingAs($admin)->get(route('admin.users.edit', $pelapor))
            ->assertOk()
            ->assertSee($pelapor->email)
            ->assertDontSee($pelapor->password_hash);
    }
}
