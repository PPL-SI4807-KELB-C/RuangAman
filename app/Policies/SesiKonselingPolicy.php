<?php

namespace App\Policies;

use App\Models\PenangananKasus;
use App\Models\SesiKonseling;
use App\Models\User;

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
     * Admin Kasus dapat melihat semua sesi;
     * Konselor hanya dapat melihat sesi untuk laporan yang ditugaskan kepadanya.
     */
    public function view(User $user, SesiKonseling $sesi): bool
    {
        if ($user->isAdminKasus()) {
            return true;
        }

        return $user->isKonselor()
            && $user->hasPermission('kelola-sesi-konseling')
            && $this->adalahKonselorPenangan($user, $sesi);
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
     * Admin Kasus dapat mengubah semua sesi; Konselor hanya sesi dari kasus yang ditanganinya.
     */
    public function update(User $user, SesiKonseling $sesi): bool
    {
        return $this->view($user, $sesi);
    }

    /**
     * Admin Kasus dapat menghapus (soft delete) semua sesi; Konselor hanya sesi dari kasus yang ditanganinya.
     */
    public function delete(User $user, SesiKonseling $sesi): bool
    {
        return $this->view($user, $sesi);
    }

    private function adalahKonselorPenangan(User $user, SesiKonseling $sesi): bool
    {
        if ($sesi->laporan_id !== null) {
            return PenangananKasus::query()
                ->where('laporan_id', $sesi->laporan_id)
                ->where('petugas_id', $user->user_id)
                ->exists();
        }

        $profilKonselorId = $user->konselor?->konselor_id;

        return $profilKonselorId !== null
            && (int) $sesi->konselor_id === (int) $profilKonselorId;
    }
}
