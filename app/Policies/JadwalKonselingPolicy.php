<?php

namespace App\Policies;

use App\Models\JadwalKonseling;
use App\Models\User;

class JadwalKonselingPolicy
{
    /**
     * Admin Kasus dan Konselor (dengan permission kelola-jadwal-konseling) dapat melihat daftar pengelolaan slot.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdminKasus()
            || ($user->isKonselor() && $user->hasPermission('kelola-jadwal-konseling'));
    }

    /**
     * Admin Kasus dapat melihat semua slot; Konselor hanya slot miliknya sendiri;
     * Pelapor dapat melihat slot tersedia atau slot yang dipesannya sendiri.
     */
    public function view(User $user, JadwalKonseling $jadwal): bool
    {
        if ($user->isAdminKasus()) {
            return true;
        }

        if ($user->isKonselor() && $user->hasPermission('kelola-jadwal-konseling')) {
            return $this->milikKonselor($user, $jadwal);
        }

        if ($user->isPelapor() && $user->hasPermission('pesan-konseling')) {
            return $jadwal->status === JadwalKonseling::STATUS_TERSEDIA
                || (int) $jadwal->user_id === (int) $user->user_id;
        }

        return false;
    }

    /**
     * Admin Kasus dan Konselor dapat membuka slot jadwal konseling baru.
     */
    public function create(User $user): bool
    {
        return $user->isAdminKasus()
            || ($user->isKonselor() && $user->hasPermission('kelola-jadwal-konseling'));
    }

    /**
     * Admin Kasus dapat mengubah semua slot; Konselor hanya slot miliknya sendiri.
     */
    public function update(User $user, JadwalKonseling $jadwal): bool
    {
        if ($user->isAdminKasus()) {
            return true;
        }

        return $user->isKonselor()
            && $user->hasPermission('kelola-jadwal-konseling')
            && $this->milikKonselor($user, $jadwal);
    }

    /**
     * Admin Kasus dapat menghapus slot tidak terpakai; Konselor hanya slot miliknya sendiri.
     */
    public function delete(User $user, JadwalKonseling $jadwal): bool
    {
        return $this->update($user, $jadwal);
    }

    /**
     * Admin Kasus atau konselor pemilik slot dapat membatalkan slot jadwal.
     */
    public function cancelSlot(User $user, JadwalKonseling $jadwal): bool
    {
        return $this->update($user, $jadwal);
    }

    /**
     * Admin Kasus atau konselor pemilik slot dapat menandai slot selesai.
     */
    public function completeSlot(User $user, JadwalKonseling $jadwal): bool
    {
        return $this->update($user, $jadwal);
    }

    /**
     * Hanya Pelapor dengan permission pesan-konseling yang dapat melihat katalog pemesanan konseling.
     */
    public function browseAvailable(User $user): bool
    {
        return $user->isPelapor() && $user->hasPermission('pesan-konseling');
    }

    /**
     * Hanya Pelapor dengan permission pesan-konseling yang dapat memesan slot jadwal.
     */
    public function book(User $user, JadwalKonseling $jadwal): bool
    {
        return $user->isPelapor() && $user->hasPermission('pesan-konseling');
    }

    /**
     * Hanya Pelapor yang dapat melihat halaman "Jadwal Konseling Saya".
     */
    public function viewOwnBookings(User $user): bool
    {
        return $user->isPelapor() && $user->hasPermission('pesan-konseling');
    }

    /**
     * Hanya Pelapor pemilik pemesanan yang dapat membatalkan janji konselingnya sendiri.
     */
    public function cancelBooking(User $user, JadwalKonseling $jadwal): bool
    {
        return $user->isPelapor()
            && $user->hasPermission('pesan-konseling')
            && (int) $jadwal->user_id === (int) $user->user_id;
    }

    private function milikKonselor(User $user, JadwalKonseling $jadwal): bool
    {
        $profilKonselorId = $user->konselor?->konselor_id;

        return $profilKonselorId !== null
            && (int) $jadwal->konselor_id === (int) $profilKonselorId;
    }
}
