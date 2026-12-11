<?php

namespace App\Policies;

use App\Models\NotifikasiSistem;
use App\Models\User;

/**
 * PBI-18: Hanya Admin Kasus yang dapat membuat, mengubah, mengirim, dan
 * menarik notifikasi sistem. Notifikasi yang sudah terkirim tidak dapat diubah.
 */
class NotifikasiSistemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminKasus();
    }

    public function view(User $user, NotifikasiSistem $notifikasiSistem): bool
    {
        return $user->isAdminKasus();
    }

    public function create(User $user): bool
    {
        return $user->isAdminKasus();
    }

    public function update(User $user, NotifikasiSistem $notifikasiSistem): bool
    {
        return $user->isAdminKasus() && ! $notifikasiSistem->sudahTerkirim();
    }

    public function kirim(User $user, NotifikasiSistem $notifikasiSistem): bool
    {
        return $this->update($user, $notifikasiSistem);
    }

    /**
     * Menghapus kiriman terjadwal, atau menarik kiriman terkirim dari semua penerima.
     */
    public function delete(User $user, NotifikasiSistem $notifikasiSistem): bool
    {
        return $user->isAdminKasus();
    }
}
