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
     * Satu jadwal hanya boleh memiliki satu catatan sesi konseling.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DomainException
     */
    public function buat(array $data): SesiKonseling
    {
        return DB::transaction(function () use ($data): SesiKonseling {
            $jadwal = DB::table('jadwal_konseling')
                ->where('jadwal_id', $data['jadwal_id'])
                ->lockForUpdate()
                ->first();

            if (! $jadwal) {
                throw new DomainException('Jadwal konseling yang dipilih tidak ditemukan.');
            }

            if (SesiKonseling::query()->where('jadwal_id', $jadwal->jadwal_id)->exists()) {
                throw new DomainException('Jadwal konseling ini sudah memiliki catatan sesi konseling.');
            }

            $sesi = SesiKonseling::query()->create([
                'jadwal_id' => $jadwal->jadwal_id,
                'catatan' => $data['catatan'],
                'hasil' => $data['hasil'],
            ]);

            if ($jadwal->status === 'dipesan') {
                DB::table('jadwal_konseling')
                    ->where('jadwal_id', $jadwal->jadwal_id)
                    ->update([
                        'status' => 'selesai',
                        'updated_at' => now(),
                    ]);
            }

            return $sesi;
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
     * Menghapus permanen catatan sesi konseling.
     */
    public function hapusPermanen(SesiKonseling $sesi): void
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
     * Mengambil daftar jadwal konseling yang belum memiliki catatan sesi.
     *
     * @return Collection<int, object>
     */
    public function jadwalBelumBersesi(?Konselor $konselor = null): Collection
    {
        return DB::table('jadwal_konseling')
            ->join('konselor', 'konselor.konselor_id', '=', 'jadwal_konseling.konselor_id')
            ->leftJoin('users', 'users.user_id', '=', 'jadwal_konseling.user_id')
            ->leftJoin('profil_pelapor', 'profil_pelapor.user_id', '=', 'jadwal_konseling.user_id')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('sesi_konseling')
                    ->whereColumn('sesi_konseling.jadwal_id', 'jadwal_konseling.jadwal_id');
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
