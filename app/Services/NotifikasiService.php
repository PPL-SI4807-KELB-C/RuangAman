<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\NotifikasiSistem;
use App\Models\PendaftaranKegiatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * PBI-18: Service pengiriman notifikasi in-app.
 *
 * - kirim(): satu notifikasi untuk satu user (dipakai juga untuk integrasi kelak).
 * - kirimNotifikasiSistem(): menyalin notifikasi sistem manual Admin Kasus ke
 *   setiap penerima sesuai target (1 user, 1 role, atau semua user).
 * - kirimYangJatuhTempo(): mengirim notifikasi terjadwal yang waktunya sudah tiba.
 */
class NotifikasiService
{
    /**
     * Membuat satu notifikasi untuk satu user, dan opsional mengirim salinan email.
     */
    public function kirim(int $userId, string $judul, string $pesan, string $tipe): ?Notifikasi
    {
        $user = User::query()->find($userId);

        if ($user === null || $user->status !== 'aktif') {
            return null;
        }

        $notifikasi = Notifikasi::create([
            'user_id' => $user->user_id,
            'judul' => mb_substr($judul, 0, 150),
            'pesan' => $pesan,
            'tipe' => mb_substr($tipe, 0, 50),
        ]);

        $this->kirimEmail($user, $notifikasi);

        return $notifikasi;
    }

    /**
     * Mengirim notifikasi sistem ke semua penerima sesuai target.
     * Aman dipanggil berulang: kiriman yang sudah terkirim tidak dikirim dua kali.
     *
     * @return int Jumlah penerima.
     */
    public function kirimNotifikasiSistem(NotifikasiSistem $notifikasiSistem): int
    {
        $penerima = DB::transaction(function () use ($notifikasiSistem) {
            /** @var NotifikasiSistem|null $kiriman */
            $kiriman = NotifikasiSistem::query()
                ->whereKey($notifikasiSistem->getKey())
                ->lockForUpdate()
                ->first();

            if ($kiriman === null || $kiriman->sudahTerkirim()) {
                return collect();
            }

            $penerima = $this->queryPenerima($kiriman)->get(['user_id', 'email', 'status']);
            $sekarang = now();

            foreach ($penerima->chunk(500) as $potongan) {
                Notifikasi::query()->insert($potongan->map(fn (User $user) => [
                    'user_id' => $user->user_id,
                    'notifikasi_sistem_id' => $kiriman->notifikasi_sistem_id,
                    'judul' => $kiriman->judul,
                    'pesan' => $kiriman->pesan,
                    'tipe' => Notifikasi::TIPE_SISTEM,
                    'read_at' => null,
                    'created_at' => $sekarang,
                ])->all());
            }

            $kiriman->update([
                'status' => NotifikasiSistem::STATUS_TERKIRIM,
                'terkirim_at' => $sekarang,
                'jumlah_penerima' => $penerima->count(),
            ]);

            return $penerima;
        });

        $notifikasiSistem->refresh();

        if (config('notifikasi.kirim_email')) {
            foreach ($penerima as $user) {
                $this->kirimEmail($user, null);
            }
        }

        return $penerima->count();
    }

    /**
     * Mengirim semua notifikasi terjadwal yang waktunya sudah tiba.
     *
     * @return int Jumlah kiriman yang diproses.
     */
    public function kirimYangJatuhTempo(): int
    {
        $jumlah = 0;

        NotifikasiSistem::query()->jatuhTempo()->orderBy('jadwal_kirim')->get()
            ->each(function (NotifikasiSistem $kiriman) use (&$jumlah) {
                $this->kirimNotifikasiSistem($kiriman);
                $jumlah++;
            });

        return $jumlah;
    }

    /**
     * Query user aktif yang menjadi penerima sebuah notifikasi sistem.
     *
     * @return Builder<User>
     */
    public function queryPenerima(NotifikasiSistem $kiriman): Builder
    {
        $query = User::query()->where('status', 'aktif');

        return match ($kiriman->target) {
            NotifikasiSistem::TARGET_USER => $query->where('user_id', $kiriman->target_user_id),
            NotifikasiSistem::TARGET_ROLE => $query->where('role_id', $kiriman->target_role_id),
            NotifikasiSistem::TARGET_KEGIATAN => $query->whereIn('user_id', PendaftaranKegiatan::query()
                ->select('user_id')
                ->where('kegiatan_id', $kiriman->target_kegiatan_id)
                ->whereIn('status_pendaftaran', NotifikasiSistem::STATUS_PENDAFTARAN_PESERTA[$kiriman->target_status_peserta] ?? [])),
            NotifikasiSistem::TARGET_SEMUA => $query,
            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Mengirim email pemberitahuan generik bila diaktifkan. Kegagalan email
     * tidak boleh menggagalkan proses bisnis utama.
     */
    private function kirimEmail(User $user, ?Notifikasi $notifikasi): void
    {
        if (! config('notifikasi.kirim_email') || empty($user->email)) {
            return;
        }

        try {
            Mail::raw(
                "Halo,\n\nAda pemberitahuan baru di akun RuangAman Anda.\n\n"
                .'Silakan masuk ke RuangAman untuk melihat detailnya: '.route('notifikasi.index')."\n\n"
                ."Demi keamanan, detail kasus tidak dicantumkan pada email ini.\n\n— RuangAman",
                function ($message) use ($user) {
                    $message->to($user->email)->subject('Pemberitahuan baru dari RuangAman');
                }
            );
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email notifikasi.', [
                'notifikasi_id' => $notifikasi?->notifikasi_id,
                'user_id' => $user->user_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
