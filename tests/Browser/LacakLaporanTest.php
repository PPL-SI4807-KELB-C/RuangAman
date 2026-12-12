<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) untuk pelacakan publik PKBC-8.
 * Partisi: kode lacak yang tidak terdaftar harus menampilkan pesan
 * "tidak ditemukan" tanpa membuka data laporan apa pun.
 */
class LacakLaporanTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function testKodeLacakTidakDitemukan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/lacak')
                ->type('kode_laporan', 'RA-2026-ZZZZZZ')
                ->press('Periksa status')
                ->waitForText('tidak ditemukan')
                ->assertSee('RA-2026-ZZZZZZ');
        });
    }
}
