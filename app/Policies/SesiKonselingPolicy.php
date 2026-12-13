<?php

namespace App\Policies;

use App\Models\SesiKonseling;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SesiKonselingPolicy
{
    /**
     * Admin Kasus dan Konselor (dengan permission kelola-sesi-konseling) dapat melihat daftar sesi.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdminKasus()
            || ($user->isKonselor() && $user->hasPermission('kelola-sesi-konseling'));
    }

    /**
     * Admin Kasus dapat melihat semua sesi; Konselor hanya sesi pada jadwal miliknya sendiri.
     */
    public function view(User $user, SesiKonseling $sesi): bool
    {
        if ($user->isAdminKasus()) {
            return true;
        }

        return $user->isKonselor()
            && $user->hasPermission('kelola-sesi-konseling')
            && $this->milikKonselor($user, $sesi);
    }

    /**
     * Admin Kasus dan Konselor dapat mencatat sesi konseling baru.
     */
    public function create(User $user): bool
    {
        return $user->isAdminKasus()
            || ($user->isKonselor() && $user->hasPermission('kelola-sesi-konseling'));
    }

    /**
     * Admin Kasus dapat mengubah semua sesi; Konselor hanya sesi miliknya sendiri.
     */
    public function update(User $user, SesiKonseling $sesi): bool
    {
        return $this->view($user, $sesi);
    }

    /**
     * Admin Kasus dapat menghapus semua sesi; Konselor hanya sesi miliknya sendiri.
     */
    public function delete(User $user, SesiKonseling $sesi): bool
    {
        return $this->view($user, $sesi);
    }

    private function milikKonselor(User $user, SesiKonseling $sesi): bool
    {
        $profilKonselorId = $user->konselor?->konselor_id;

        if ($profilKonselorId === null) {
            return false;
        }

        $jadwalKonselorId = DB::table('jadwal_konseling')
            ->where('jadwal_id', $sesi->jadwal_id)
            ->value('konselor_id');

        return $jadwalKonselorId !== null && (int) $jadwalKonselorId === (int) $profilKonselorId;
    }
}
