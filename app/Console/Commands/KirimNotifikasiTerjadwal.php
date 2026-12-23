<?php

namespace App\Console\Commands;

use App\Services\NotifikasiService;
use Illuminate\Console\Command;

/**
 * PBI-18: Mengirim notifikasi sistem terjadwal yang waktunya sudah tiba.
 * Dijadwalkan tiap menit oleh NotifikasiServiceProvider (php artisan schedule:work).
 */
class KirimNotifikasiTerjadwal extends Command
{
    protected $signature = 'notifikasi:kirim-terjadwal';

    protected $description = 'Kirim notifikasi sistem terjadwal yang sudah jatuh tempo (PBI-18)';

    public function handle(NotifikasiService $notifikasiService): int
    {
        $jumlah = $notifikasiService->kirimYangJatuhTempo();

        $this->info("{$jumlah} notifikasi terjadwal dikirim.");

        return self::SUCCESS;
    }
}
