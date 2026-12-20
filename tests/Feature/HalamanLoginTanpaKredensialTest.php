<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * PKBC-70: halaman login tidak boleh menampilkan email akun uji maupun kata sandinya.
 */
class HalamanLoginTanpaKredensialTest extends TestCase
{
    public function test_halaman_login_tidak_menampilkan_akun_uji_dan_kata_sandi(): void
    {
        $this->withoutVite();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertDontSee('Akun uji coba')
            ->assertDontSee('admin@ruangaman.test')
            ->assertDontSee('konselor@ruangaman.test')
            ->assertDontSee('pelapor@ruangaman.test')
            ->assertDontSee('Kata sandi semua akun');
    }
}
