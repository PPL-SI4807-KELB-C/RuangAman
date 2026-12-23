<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

/**
 * UAT-006: Lupa Password dan atur ulang kata sandi lewat tautan email.
 */
class LupaPasswordTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_UMUM = 'Jika email tersebut terdaftar dan aktif, tautan untuk mengatur ulang kata sandi sudah kami kirim. Periksa kotak masuk Anda.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function pelapor(): User
    {
        return User::query()->where('email', 'pelapor@ruangaman.test')->firstOrFail();
    }

    public function test_halaman_login_punya_tautan_lupa_password(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertSee(route('password.request'), false);
    }

    public function test_formulir_permintaan_tampil(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Kirim tautan atur ulang');
    }

    public function test_akun_aktif_menerima_email_dengan_tautan_reset(): void
    {
        Notification::fake();
        $user = $this->pelapor();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('success', self::PESAN_UMUM);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notif) use ($user) {
            $email = $notif->toMail($user);

            return $email->subject === 'Atur ulang kata sandi RuangAman'
                && str_contains($email->actionUrl, '/reset-password/')
                && str_contains($email->actionUrl, urlencode($user->email));
        });
    }

    public function test_email_tidak_terdaftar_mendapat_pesan_sama_dan_tidak_ada_email_terkirim(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'tidak.ada@ruangaman.test'])
            ->assertSessionHas('success', self::PESAN_UMUM);

        Notification::assertNothingSent();
    }

    public function test_gagal_kirim_email_tidak_menjadi_500_dan_pesannya_tetap_sama(): void
    {
        // Port tertutup: pengiriman SMTP sungguhan gagal. Dulu hanya email terdaftar yang
        // berujung HTTP 500, sehingga formulir ini bisa dipakai menebak akun.
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
        ]);
        Exceptions::fake();

        foreach ([$this->pelapor()->email, 'tidak.ada@ruangaman.test'] as $email) {
            $this->from(route('password.request'))
                ->post(route('password.email'), ['email' => $email])
                ->assertRedirect(route('password.request'))
                ->assertSessionHas('success', self::PESAN_UMUM);
        }

        Exceptions::assertReported(TransportException::class);
        Exceptions::assertReportedCount(1);
    }

    public function test_akun_nonaktif_tidak_menerima_email_tetapi_pesannya_sama(): void
    {
        Notification::fake();
        $akun = User::query()->create([
            'role_id' => Role::query()->where('nama_role', 'Pelapor')->value('role_id'),
            'nama_tampilan' => 'Akun Nonaktif',
            'email' => 'nonaktif@ruangaman.test',
            'password_hash' => 'Rahasia123!',
            'status' => 'nonaktif',
        ]);

        $this->post(route('password.email'), ['email' => $akun->email])
            ->assertSessionHas('success', self::PESAN_UMUM);

        Notification::assertNothingSent();
    }

    public function test_email_wajib_diisi_dan_berformat_benar(): void
    {
        $this->post(route('password.email'), ['email' => ''])->assertSessionHasErrors('email');
        $this->post(route('password.email'), ['email' => 'bukan-email'])->assertSessionHasErrors('email');
    }

    public function test_formulir_reset_tampil_dengan_token_dan_email(): void
    {
        $this->get(route('password.reset', ['token' => 'token-uji', 'email' => 'pelapor@ruangaman.test']))
            ->assertOk()
            ->assertSee('name="token" value="token-uji"', false)
            ->assertSee('pelapor@ruangaman.test');
    }

    public function test_token_valid_mengganti_kata_sandi_lalu_bisa_login_dengan_yang_baru(): void
    {
        $user = $this->pelapor();
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'SandiBaru123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_token_hanya_bisa_dipakai_sekali(): void
    {
        $user = $this->pelapor();
        $token = Password::createToken($user);
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'];

        $this->post(route('password.update'), $data)->assertRedirect(route('login'));
        $this->post(route('password.update'), $data)->assertSessionHasErrors('email');
    }

    public function test_token_salah_ditolak_dan_kata_sandi_tidak_berubah(): void
    {
        $user = $this->pelapor();

        $this->post(route('password.update'), [
            'token' => 'token-palsu',
            'email' => $user->email,
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertSessionHasErrors('email');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
    }

    public function test_kata_sandi_baru_harus_memenuhi_aturan_dan_cocok_dengan_konfirmasi(): void
    {
        $user = $this->pelapor();
        $token = Password::createToken($user);

        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'SandiBaru123', 'password_confirmation' => 'Beda12345'])
            ->assertSessionHasErrors('password');
    }

    public function test_akun_nonaktif_tidak_bisa_reset_walau_punya_token(): void
    {
        $user = $this->pelapor();
        $token = Password::createToken($user);
        $user->update(['status' => 'nonaktif']);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertSessionHasErrors('email');
    }
}
