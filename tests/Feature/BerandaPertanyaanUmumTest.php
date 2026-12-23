<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaPertanyaanUmumTest extends TestCase
{
    use RefreshDatabase;

    public function test_pertanyaan_umum_menautkan_pusat_bantuan_dan_hanya_yang_pertama_terbuka(): void
    {
        $this->withoutVite();

        $html = $this->get('/')
            ->assertOk()
            ->assertSee('Masih ada pertanyaan?')
            ->assertSee('Buka Pusat Bantuan')
            ->assertSee('href="'.route('faq.index').'"', false)
            ->assertSee('Bagaimana jika kode laporan hilang?')
            ->getContent();

        $this->assertSame(4, preg_match_all('/<details class="group"/', $html));
        $this->assertSame(1, preg_match_all('/<details class="group"\s+open/', $html));
    }
}
