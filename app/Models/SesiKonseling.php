<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class SesiKonseling extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sesi_konseling';

    protected $primaryKey = 'sesi_id';

    protected $fillable = [
        'laporan_id',
        'konselor_id',
        'jadwal_id',
        'catatan',
        'hasil',
    ];

    public function getRouteKeyName(): string
    {
        return 'sesi_id';
    }

    public function laporanKasus(): BelongsTo
    {
        return $this->belongsTo(LaporanKasus::class, 'laporan_id', 'laporan_id');
    }

    public function konselor(): BelongsTo
    {
        return $this->belongsTo(Konselor::class, 'konselor_id', 'konselor_id');
    }

    public function jadwalKonseling(): BelongsTo
    {
        return $this->belongsTo(JadwalKonseling::class, 'jadwal_id', 'jadwal_id');
    }

    /**
     * Mengambil ringkasan jadwal, konselor, dan alias pelapor secara read-only
     * tanpa mengekspos email. Mengembalikan null bila sesi tidak terikat jadwal.
     */
    public function jadwalInfo(): ?object
    {
        if (! $this->jadwal_id) {
            return null;
        }

        return DB::table('jadwal_konseling')
            ->join('konselor', 'konselor.konselor_id', '=', 'jadwal_konseling.konselor_id')
            ->leftJoin('users', 'users.user_id', '=', 'jadwal_konseling.user_id')
            ->leftJoin('profil_pelapor', 'profil_pelapor.user_id', '=', 'jadwal_konseling.user_id')
            ->where('jadwal_konseling.jadwal_id', $this->jadwal_id)
            ->select([
                'jadwal_konseling.jadwal_id',
                'jadwal_konseling.konselor_id',
                'jadwal_konseling.user_id',
                'jadwal_konseling.tanggal',
                'jadwal_konseling.waktu_mulai',
                'jadwal_konseling.waktu_selesai',
                'jadwal_konseling.metode',
                'jadwal_konseling.lokasi_atau_tautan',
                'jadwal_konseling.status as status_jadwal',
                'konselor.nama as nama_konselor',
                'konselor.spesialisasi as spesialisasi_konselor',
                'konselor.user_id as konselor_user_id',
                'users.nama_tampilan as nama_tampilan_pelapor',
                'profil_pelapor.alias as alias_pelapor',
            ])
            ->first();
    }
}
