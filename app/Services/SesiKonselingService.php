<?php

namespace App\Services;

use App\Models\Konselor;
use App\Models\SesiKonseling;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SesiKonselingService
{
    /**
     * Mencatat hasil sesi konseling baru dalam transaksi terkunci.
     * Sesi merujuk laporan_id + konselor_id dengan jadwal_id opsional (nullable).
     * Tidak memutasi tabel jadwal_konseling milik PBI-14.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DomainException
     */
    public function buat(array $data): SesiKonseling
    {
        return DB::transaction(function () use ($data): SesiKonseling {
            $jadwalId = ! empty($data['jadwal_id']) ? (int) $data['jadwal_id'] : null;

            if ($jadwalId !== null) {
                $jadwal = DB::table('jadwal_konseling')
                    ->where('jadwal_id', $jadwalId)
                    ->lockForUpdate()
                    ->first();

                if (! $jadwal) {
                    throw new DomainException('Jadwal konseling yang dipilih tidak ditemukan.');
                }

                if ($jadwal->status !== 'dipesan') {
                    throw new DomainException('Sesi konseling hanya dapat dicatat untuk jadwal yang sudah dipesan.');
                }

                if (\Illuminate\Support\Carbon::parse($jadwal->tanggal)->toDateString() > now()->toDateString()) {
                    throw new DomainException('Sesi konseling hanya dapat dicatat untuk jadwal yang tanggalnya hari ini atau sudah lewat.');
                }

                if (SesiKonseling::query()->where('jadwal_id', $jadwal->jadwal_id)->exists()) {
                    throw new DomainException('Jadwal konseling ini sudah memiliki catatan sesi konseling.');
                }
            }

            return SesiKonseling::query()->create([
                'laporan_id' => (int) $data['laporan_id'],
                'konselor_id' => (int) $data['konselor_id'],
                'jadwal_id' => $jadwalId,
                'catatan' => $data['catatan'],
                'hasil' => $data['hasil'],
            ]);
        });
    }

    /**
     * Memperbarui catatan dan rekomendasi hasil sesi konseling.
     *
     * @param  array<string, mixed>  $data
     */
    public function perbarui(SesiKonseling $sesi, array $data): SesiKonseling
    {
        $sesi->update([
            'catatan' => $data['catatan'],
            'hasil' => $data['hasil'],
        ]);

        return $sesi->fresh();
    }

    /**
     * Menghapus (soft delete) catatan sesi konseling.
     */
    public function hapus(SesiKonseling $sesi): void
    {
        DB::transaction(function () use ($sesi): void {
            /** @var SesiKonseling $locked */
            $locked = SesiKonseling::query()
                ->where('sesi_id', $sesi->sesi_id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->delete();
        });
    }

    /**
     * Mengambil daftar jadwal konseling berstatus 'dipesan' dengan tanggal <= hari ini
     * yang belum memiliki catatan sesi aktif (non-soft-deleted).
     *
     * @return Collection<int, object>
     */
    public function jadwalBelumBersesi(?Konselor $konselor = null): Collection
    {
        return DB::table('jadwal_konseling')
            ->join('konselor', 'konselor.konselor_id', '=', 'jadwal_konseling.konselor_id')
            ->leftJoin('users', 'users.user_id', '=', 'jadwal_konseling.user_id')
            ->leftJoin('profil_pelapor', 'profil_pelapor.user_id', '=', 'jadwal_konseling.user_id')
            ->where('jadwal_konseling.status', 'dipesan')
            ->whereDate('jadwal_konseling.tanggal', '<=', now()->toDateString())
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('sesi_konseling')
                    ->whereColumn('sesi_konseling.jadwal_id', 'jadwal_konseling.jadwal_id')
                    ->whereNull('sesi_konseling.deleted_at');
            })
            ->when($konselor !== null, function ($query) use ($konselor): void {
                $query->where('jadwal_konseling.konselor_id', $konselor->konselor_id);
            })
            ->orderByDesc('jadwal_konseling.tanggal')
            ->orderBy('jadwal_konseling.waktu_mulai')
            ->select([
                'jadwal_konseling.jadwal_id',
                'jadwal_konseling.tanggal',
                'jadwal_konseling.waktu_mulai',
                'jadwal_konseling.waktu_selesai',
                'jadwal_konseling.metode',
                'jadwal_konseling.status',
                'konselor.nama as nama_konselor',
                'users.nama_tampilan as nama_tampilan_pelapor',
                'profil_pelapor.alias as alias_pelapor',
            ])
            ->get();
    }
}
