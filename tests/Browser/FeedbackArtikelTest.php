<?php

namespace Tests\Browser;

use App\Models\Artikel;
use App\Models\FeedbackArtikel;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) untuk PBI-12 (Manajemen Feedback Artikel).
 * Partisi pengujian mengikuti UAT Test Cases (UAT-046 dan UAT-047):
 *  - UAT-046: Pelapor membuka artikel terbit, mengirim feedback "Sangat membantu",
 *    memverifikasi status Menunggu Moderasi di /feedback-saya, lalu mengubah dan menghapus feedback.
 *  - UAT-047: Admin Kasus membuka /admin/feedback-artikel, menyetujui feedback menunggu,
 *    lalu memverifikasi feedback yang disetujui tampil di halaman artikel publik.
 * Data uji memakai akun dan seeder dari DatabaseSeeder (SQLite khusus Dusk).
 */
class FeedbackArtikelTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Jalankan DatabaseSeeder setelah migrasi agar akun dan artikel uji tersedia. */
    protected $seed = true;

    public function test_uat_046_pelapor_mengirim_dan_mengelola_feedback(): void
    {
        $pelapor = User::query()
            ->where('email', 'pelapor@ruangaman.test')
            ->firstOrFail();

        $artikel = Artikel::query()
            ->terpublikasi()
            ->firstOrFail();

        $this->browse(function (Browser $browser) use ($pelapor, $artikel) {
            // 1. Login Pelapor dan buka artikel
            $browser->loginAs($pelapor)
                ->visit('/artikel/'.$artikel->slug)
                ->assertSee($artikel->judul)
                ->assertSee('Feedback Artikel');

            // 2. Kirim feedback ("Sangat membantu")
            $browser->type('isi_feedback', 'Sangat membantu')
                ->press('Kirim Feedback')
                ->waitForText('Feedback berhasil dikirim dan menunggu moderasi Admin Kasus.');

            // 3. Buka /feedback-saya
            $browser->visit('/feedback-saya')
                ->assertSee('Feedback Artikel Saya')
                ->assertSee('Sangat membantu')
                ->assertSee('Menunggu Moderasi')
                ->screenshot('uat046_pbi12_kirim');

            // 4a. Ubah feedback
            $browser->clickLink('Ubah')
                ->waitForText('Ubah Feedback Artikel')
                ->clear('isi_feedback')
                ->type('isi_feedback', 'Sangat membantu dan jelas dipahami.')
                ->press('Simpan Perubahan')
                ->waitForLocation('/feedback-saya')
                ->waitForText('Feedback berhasil diperbarui dan akan dimoderasi ulang.')
                ->assertSee('Sangat membantu dan jelas dipahami.')
                ->assertSee('Menunggu Moderasi')
                ->screenshot('uat046_pbi12_ubah');

            // 4b. Hapus feedback
            $browser->press('Hapus')
                ->waitForText('Ya, Hapus Feedback')
                ->press('Ya, Hapus Feedback')
                ->waitForLocation('/feedback-saya')
                ->waitForText('Feedback berhasil dihapus.')
                ->within('tbody', function (Browser $table) {
                    $table->assertDontSee('Sangat membantu dan jelas dipahami.');
                })
                ->screenshot('uat046_pbi12_hapus');
        });
    }

    public function test_uat_047_admin_memoderasi_feedback(): void
    {
        $admin = User::query()
            ->where('email', 'admin@ruangaman.test')
            ->firstOrFail();

        $pelapor = User::query()
            ->where('email', 'pelapor@ruangaman.test')
            ->firstOrFail();

        $artikel = Artikel::query()
            ->terpublikasi()
            ->firstOrFail();

        // Precondition: ada feedback menunggu (dari UAT-046)
        FeedbackArtikel::query()->create([
            'artikel_id' => $artikel->artikel_id,
            'user_id' => $pelapor->user_id,
            'isi_feedback' => 'Sangat membantu',
            'status_moderasi' => FeedbackArtikel::STATUS_PENDING,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $artikel) {
            // 1. Buka /admin/feedback-artikel
            $browser->loginAs($admin)
                ->visit('/admin/feedback-artikel')
                ->assertSee('Moderasi Feedback Artikel')
                ->assertSee('Sangat membantu')
                ->assertSee('Menunggu Moderasi')
                ->screenshot('uat047_pbi12_daftar');

            // 2. Setujui feedback
            $browser->clickLink('Tinjau')
                ->waitForText('Detail Feedback Artikel')
                ->select('status_moderasi', FeedbackArtikel::STATUS_DISETUJUI)
                ->press('Simpan Moderasi')
                ->waitForText('Status moderasi feedback berhasil diperbarui.')
                ->assertSee('Disetujui')
                ->screenshot('uat047_pbi12_setujui');

            // 3. Buka artikel publik
            $browser->logout()
                ->visit('/artikel/'.$artikel->slug)
                ->assertSee($artikel->judul)
                ->assertSee('Sangat membantu')
                ->screenshot('uat047_pbi12_tampil_publik');
        });
    }
}
