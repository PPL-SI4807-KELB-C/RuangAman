<?php

namespace App\Services;

use App\Models\JadwalKonseling;
use App\Models\Konselor;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class JadwalKonselingService
{
    /**
     * Membuat slot jadwal konseling baru dalam transaksi terkunci.
     * Konselor wajib berstatus aktif dan slot (konselor_id, tanggal, waktu_mulai) harus unik.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DomainException
     */
    public function buatSlot(array $data): JadwalKonseling
    {
        return DB::transaction(function () use ($data): JadwalKonseling {
            /** @var Konselor|null $konselor */
            $konselor = Konselor::query()
                ->where('konselor_id', $data['konselor_id'])
                ->lockForUpdate()
                ->first();

            if (! $konselor) {
                throw new DomainException('Profil konselor tidak ditemukan.');
            }

            if (! $konselor->bisaMenerimaJadwal()) {
                throw new DomainException(
                    "Slot jadwal baru tidak dapat dibuat karena konselor \"{$konselor->nama}\" berstatus {$konselor->statusLabel()}."
                );
            }

            $duplikat = JadwalKonseling::query()
                ->where('konselor_id', $konselor->konselor_id)
                ->whereDate('tanggal', $data['tanggal'])
                ->where('waktu_mulai', $data['waktu_mulai'])
                ->exists();

            if ($duplikat) {
                throw new DomainException('Konselor sudah memiliki slot jadwal pada tanggal dan waktu mulai tersebut.');
            }

            return JadwalKonseling::query()->create([
                'konselor_id' => $konselor->konselor_id,
                'user_id' => null,
                'tanggal' => $data['tanggal'],
                'waktu_mulai' => $data['waktu_mulai'],
                'waktu_selesai' => $data['waktu_selesai'],
                'metode' => $data['metode'],
                'lokasi_atau_tautan' => $data['lokasi_atau_tautan'] ?? null,
                'status' => JadwalKonseling::STATUS_TERSEDIA,
            ]);
        });
    }

    /**
     * Memperbarui informasi slot jadwal konseling dengan menjaga integritas pemesanan dan sesi.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DomainException
     */
    public function perbaruiSlot(JadwalKonseling $jadwal, array $data): JadwalKonseling
    {
        return DB::transaction(function () use ($jadwal, $data): JadwalKonseling {
            /** @var JadwalKonseling $locked */
            $locked = JadwalKonseling::query()
                ->where('jadwal_id', $jadwal->jadwal_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === JadwalKonseling::STATUS_SELESAI) {
                throw new DomainException('Slot jadwal yang sudah selesai tidak dapat diubah lagi.');
            }

            $targetKonselorId = (int) ($data['konselor_id'] ?? $locked->konselor_id);
            $targetStatus = $data['status'] ?? $locked->status;

            if ($locked->user_id !== null && $targetStatus === JadwalKonseling::STATUS_TERSEDIA) {
                throw new DomainException(
                    'Slot yang sudah dipesan tidak dapat diubah langsung ke Tersedia. Pembatalan pemesanan dilakukan oleh pelapor atau melalui aksi Batalkan Jadwal.'
                );
            }

            if ($locked->user_id === null && in_array($targetStatus, [JadwalKonseling::STATUS_DIPESAN, JadwalKonseling::STATUS_SELESAI], true)) {
                throw new DomainException('Slot tanpa pemesan tidak dapat berstatus Dipesan atau Selesai.');
            }

            if ($targetStatus === JadwalKonseling::STATUS_TERSEDIA) {
                /** @var Konselor|null $konselor */
                $konselor = Konselor::query()
                    ->where('konselor_id', $targetKonselorId)
                    ->first();

                if (! $konselor || ! $konselor->bisaMenerimaJadwal()) {
                    throw new DomainException('Slot tidak dapat berstatus Tersedia jika konselor sedang cuti atau nonaktif.');
                }
            }

            $duplikat = JadwalKonseling::query()
                ->where('konselor_id', $targetKonselorId)
                ->whereDate('tanggal', $data['tanggal'])
                ->where('waktu_mulai', $data['waktu_mulai'])
                ->where('jadwal_id', '!=', $locked->jadwal_id)
                ->exists();

            if ($duplikat) {
                throw new DomainException('Konselor sudah memiliki slot jadwal lain pada tanggal dan waktu mulai tersebut.');
            }

            $locked->update([
                'konselor_id' => $targetKonselorId,
                'tanggal' => $data['tanggal'],
                'waktu_mulai' => $data['waktu_mulai'],
                'waktu_selesai' => $data['waktu_selesai'],
                'metode' => $data['metode'],
                'lokasi_atau_tautan' => $data['lokasi_atau_tautan'] ?? null,
                'status' => $targetStatus,
            ]);

            return $locked->fresh(['konselor', 'pelapor.profilPelapor']);
        });
    }

    /**
     * Memesan slot jadwal konseling oleh Pelapor secara atomik untuk mencegah double-booking.
     *
     * @throws DomainException
     */
    public function pesanSlot(JadwalKonseling $jadwal, User $pelapor): JadwalKonseling
    {
        if (! $pelapor->isPelapor()) {
            throw new DomainException('Hanya akun Pelapor yang dapat memesan jadwal konseling.');
        }

        return DB::transaction(function () use ($jadwal, $pelapor): JadwalKonseling {
            /** @var JadwalKonseling $locked */
            $locked = JadwalKonseling::query()
                ->with('konselor')
                ->where('jadwal_id', $jadwal->jadwal_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== JadwalKonseling::STATUS_TERSEDIA || $locked->user_id !== null) {
                throw new DomainException('Maaf, slot jadwal ini sudah dipesan oleh pengguna lain atau tidak lagi tersedia.');
            }

            if (! $locked->konselor || ! $locked->konselor->bisaMenerimaJadwal()) {
                throw new DomainException('Konselor untuk jadwal ini sedang tidak aktif menerima sesi konseling.');
            }

            if ($locked->sudahDimulai()) {
                throw new DomainException('Slot jadwal ini tidak dapat dipesan karena waktunya telah lewat.');
            }

            $bentrokPelapor = JadwalKonseling::query()
                ->where('user_id', $pelapor->user_id)
                ->where('status', JadwalKonseling::STATUS_DIPESAN)
                ->whereDate('tanggal', $locked->tanggal->format('Y-m-d'))
                ->where('waktu_mulai', '<', $locked->waktu_selesai)
                ->where('waktu_selesai', '>', $locked->waktu_mulai)
                ->exists();

            if ($bentrokPelapor) {
                throw new DomainException('Anda sudah memiliki jadwal konseling lain yang waktunya bertumpukan pada tanggal tersebut.');
            }

            $locked->update([
                'user_id' => $pelapor->user_id,
                'status' => JadwalKonseling::STATUS_DIPESAN,
            ]);

            return $locked->fresh(['konselor']);
        });
    }

    /**
     * Membatalkan pemesanan oleh Pelapor sebelum waktu sesi dimulai,
     * sehingga slot kembali tersedia untuk dipesan ulang.
     *
     * @throws DomainException
     */
    public function batalkanPemesananOlehPelapor(JadwalKonseling $jadwal, User $pelapor): JadwalKonseling
    {
        return DB::transaction(function () use ($jadwal, $pelapor): JadwalKonseling {
            /** @var JadwalKonseling $locked */
            $locked = JadwalKonseling::query()
                ->with('konselor')
                ->where('jadwal_id', $jadwal->jadwal_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $locked->user_id !== (int) $pelapor->user_id) {
                throw new DomainException('Anda tidak berhak membatalkan jadwal milik pelapor lain.');
            }

            if ($locked->status !== JadwalKonseling::STATUS_DIPESAN) {
                throw new DomainException('Hanya jadwal berstatus Dipesan yang dapat dibatalkan.');
            }

            if ($locked->sudahDimulai()) {
                throw new DomainException('Jadwal tidak dapat dibatalkan karena waktu sesi konseling sudah dimulai.');
            }

            $locked->update([
                'user_id' => null,
                'status' => JadwalKonseling::STATUS_TERSEDIA,
            ]);

            return $locked->fresh(['konselor']);
        });
    }

    /**
     * Membatalkan slot jadwal oleh Admin Kasus atau Konselor pemilik slot.
     *
     * @throws DomainException
     */
    public function batalkanSlotOlehPetugas(JadwalKonseling $jadwal): JadwalKonseling
    {
        return DB::transaction(function () use ($jadwal): JadwalKonseling {
            /** @var JadwalKonseling $locked */
            $locked = JadwalKonseling::query()
                ->where('jadwal_id', $jadwal->jadwal_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === JadwalKonseling::STATUS_SELESAI) {
                throw new DomainException('Slot jadwal yang sudah selesai tidak dapat dibatalkan.');
            }

            if ($locked->status === JadwalKonseling::STATUS_DIBATALKAN) {
                throw new DomainException('Slot jadwal ini sudah berstatus Dibatalkan.');
            }

            if ($locked->hasSesiKonseling()) {
                throw new DomainException('Slot jadwal yang sudah memiliki catatan sesi konseling tidak dapat dibatalkan.');
            }

            $locked->update([
                'status' => JadwalKonseling::STATUS_DIBATALKAN,
            ]);

            return $locked->fresh(['konselor', 'pelapor.profilPelapor']);
        });
    }

    /**
     * Menandai slot yang sudah dipesan menjadi Selesai.
     *
     * @throws DomainException
     */
    public function tandaiSelesai(JadwalKonseling $jadwal): JadwalKonseling
    {
        return DB::transaction(function () use ($jadwal): JadwalKonseling {
            /** @var JadwalKonseling $locked */
            $locked = JadwalKonseling::query()
                ->where('jadwal_id', $jadwal->jadwal_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== JadwalKonseling::STATUS_DIPESAN || $locked->user_id === null) {
                throw new DomainException('Hanya slot jadwal berstatus Dipesan yang dapat ditandai selesai.');
            }

            $locked->update([
                'status' => JadwalKonseling::STATUS_SELESAI,
            ]);

            return $locked->fresh(['konselor', 'pelapor.profilPelapor']);
        });
    }

    /**
     * Menghapus permanen slot jadwal jika belum pernah dipesan dan belum memiliki sesi konseling.
     *
     * @throws DomainException
     */
    public function hapusPermanen(JadwalKonseling $jadwal): void
    {
        DB::transaction(function () use ($jadwal): void {
            /** @var JadwalKonseling $locked */
            $locked = JadwalKonseling::query()
                ->where('jadwal_id', $jadwal->jadwal_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->hasSesiKonseling()) {
                throw new DomainException('Slot jadwal tidak dapat dihapus permanen karena sudah memiliki catatan sesi konseling.');
            }

            if ($locked->user_id !== null || in_array($locked->status, [JadwalKonseling::STATUS_DIPESAN, JadwalKonseling::STATUS_SELESAI], true)) {
                throw new DomainException(
                    'Slot jadwal yang sudah dipesan atau selesai tidak dapat dihapus permanen. Gunakan aksi Batalkan Jadwal sebagai gantinya.'
                );
            }

            $locked->delete();
        });
    }
}
