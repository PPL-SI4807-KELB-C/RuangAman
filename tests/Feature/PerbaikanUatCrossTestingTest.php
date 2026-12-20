<?php

namespace Tests\Feature;

use App\Models\KontakBantuan;
use App\Models\LayananBantuan;
use App\Models\StatusKasus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regresi untuk temuan cross testing UAT yang diperbaiki di PKBC-67 s.d. PKBC-69 dan PKBC-52.
 */
class PerbaikanUatCrossTestingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();
    }

    /** DEF-011 / UAT-051 */
    public function test_detail_layanan_bantuan_tampil_dengan_tombol_hapus(): void
    {
        $layanan = LayananBantuan::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('instansi.layanan.show', [$layanan->instansi_id, $layanan]))
            ->assertOk()
            ->assertSee($layanan->nama_layanan)
            ->assertSee('open-confirm-modal', false)
            ->assertSee(route('instansi.layanan.destroy', [$layanan->instansi_id, $layanan]), false);
    }

    /** DEF-012 / UAT-053 */
    public function test_detail_kontak_bantuan_tampil_dengan_tombol_hapus(): void
    {
        $kontak = KontakBantuan::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('instansi.kontak.show', [$kontak->instansi_id, $kontak]))
            ->assertOk()
            ->assertSee($kontak->nilai_kontak)
            ->assertSee('open-confirm-modal', false)
            ->assertSee(route('instansi.kontak.destroy', [$kontak->instansi_id, $kontak]), false);
    }

    /**
     * DEF-013 / UAT-023: tidak ada halaman detail status. GET ke URL itu kini dijawab
     * 405 (URL yang sama hanya dipakai untuk PUT/DELETE), bukan lagi HTTP 500.
     */
    public function test_url_detail_status_kasus_tidak_tersedia(): void
    {
        $status = StatusKasus::query()->firstOrFail();

        $this->assertFalse(app('router')->has('admin.status-kasus.show'));

        $this->actingAs($this->admin)
            ->get('/admin/status-kasus/'.$status->getKey())
            ->assertMethodNotAllowed();

        $this->actingAs($this->admin)
            ->get(route('admin.status-kasus.index'))
            ->assertOk();
    }

    /** DEF-001 / UAT-043: modal konfirmasi hanya dirender sekali (dari layout). */
    public function test_halaman_admin_artikel_hanya_punya_satu_modal_konfirmasi(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.artikel.index'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'x-ref="confirmButton"'));
    }
}
