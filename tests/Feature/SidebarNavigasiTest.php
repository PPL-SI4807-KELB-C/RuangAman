<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PKBC-66: sidebar navigasi dengan submenu untuk pengguna yang login.
 */
class SidebarNavigasiTest extends TestCase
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

    public function test_tamu_memakai_menu_atas_tanpa_sidebar(): void
    {
        $this->get(route('artikel.index'))
            ->assertOk()
            ->assertSee('aria-label="Navigasi utama"', false)
            ->assertDontSee('id="sidebar-navigasi"', false);
    }

    public function test_admin_melihat_sidebar_dengan_grup_ruang_admin(): void
    {
        $this->actingAs($this->akun('admin@ruangaman.test'))
            ->get(route('admin.artikel.index'))
            ->assertOk()
            ->assertSee('id="sidebar-navigasi"', false)
            ->assertDontSee('aria-label="Navigasi utama"', false)
            ->assertSeeInOrder(['Ruang Admin', 'Penanganan Kasus', 'Konseling', 'Tata Kelola Konten', 'Pengguna &amp; Sistem'], false)
            ->assertSee('Akun Pengguna')
            ->assertSee('Notifikasi Sistem')
            ->assertDontSee('Layanan Saya');
    }

    public function test_halaman_aktif_ditandai_dan_grupnya_terbuka(): void
    {
        $html = $this->actingAs($this->akun('admin@ruangaman.test'))
            ->get(route('admin.users.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('admin.users.index'), '/').'"\s+aria-current="page"/', $html);
        $this->assertStringContainsString('x-data="{ buka: true }"', $html);
    }

    public function test_pelapor_melihat_layanan_saya_tanpa_menu_admin(): void
    {
        $this->actingAs($this->akun('pelapor@ruangaman.test'))
            ->get(route('laporan.index'))
            ->assertOk()
            ->assertSee('Layanan Saya')
            ->assertSee('Buat Laporan')
            ->assertSee('Pesan Konseling')
            ->assertSee('Feedback Saya')
            ->assertDontSee('Ruang Admin')
            ->assertDontSee('Akun Pengguna');
    }

    public function test_konselor_melihat_ruang_konselor_tanpa_menu_admin(): void
    {
        $this->actingAs($this->akun('konselor@ruangaman.test'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ruang Konselor')
            ->assertSee('Log Penanganan')
            ->assertSee('Sesi Konseling')
            ->assertDontSee('Ruang Admin')
            ->assertDontSee('Layanan Saya');
    }

    public function test_sidebar_punya_tombol_keluar_dan_terhubung_ke_tombol_menu(): void
    {
        $this->actingAs($this->akun('pelapor@ruangaman.test'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Keluar Akun')
            ->assertSee('aria-label="Buka menu"', false)
            ->assertSee('aria-controls="sidebar-navigasi"', false);
    }
}
