<?php

namespace App\Providers;

use App\Console\Commands\KirimNotifikasiTerjadwal;
use App\Models\Notifikasi;
use App\Models\NotifikasiSistem;
use App\Models\User;
use App\Policies\NotifikasiPolicy;
use App\Policies\NotifikasiSistemPolicy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * PBI-18: Seluruh integrasi Manajemen Notifikasi Sistem dipusatkan di sini
 * (rute, policy, gate, badge navbar, dan penjadwal kiriman), sehingga
 * kode milik PBI lain tidak perlu diubah.
 *
 * Pemicu notifikasi otomatis dari modul lain sengaja belum dipasang; akan
 * diintegrasikan bersama Tim-2 memakai NotifikasiService::kirim().
 */
class NotifikasiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerRoutes();
        $this->registerAuthorization();
        $this->registerNavbarBadge();
        $this->registerPenjadwal();
    }

    private function registerRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware('web')->group(base_path('routes/notifikasi.php'));
    }

    private function registerAuthorization(): void
    {
        Gate::policy(Notifikasi::class, NotifikasiPolicy::class);
        Gate::policy(NotifikasiSistem::class, NotifikasiSistemPolicy::class);
        Gate::define('kelola-notifikasi', fn (User $user) => $user->hasPermission('kelola-notifikasi'));
    }

    /**
     * Jumlah notifikasi belum dibaca untuk lonceng di navbar.
     */
    private function registerNavbarBadge(): void
    {
        View::composer('layouts.app', function ($view) {
            $jumlah = Auth::check()
                ? Notifikasi::query()->milik(Auth::user())->belumDibaca()->count()
                : 0;

            $view->with('jumlahNotifikasiBelumDibaca', $jumlah);
        });
    }

    /**
     * Kiriman terjadwal diproses tiap menit (php artisan schedule:work).
     */
    private function registerPenjadwal(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([KirimNotifikasiTerjadwal::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('notifikasi:kirim-terjadwal')->everyMinute()->withoutOverlapping();
        });
    }
}
