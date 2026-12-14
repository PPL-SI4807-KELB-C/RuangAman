<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class ZonaWaktuTest extends TestCase
{
    public function test_zona_waktu_aplikasi_default_wib(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', date_default_timezone_get());
    }

    public function test_waktu_sekarang_ditampilkan_dalam_wib(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 14:23:00', 'UTC'));

        $this->assertSame('21:23', now()->format('H:i'));

        Carbon::setTestNow();
    }
}
