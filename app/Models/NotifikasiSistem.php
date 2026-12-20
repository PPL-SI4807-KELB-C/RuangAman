<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * PBI-18: Notifikasi sistem manual yang dibuat Admin Kasus untuk 1 user,
 * 1 role, atau semua user, dikirim langsung atau terjadwal.
 */
class NotifikasiSistem extends Model
{
    public const TARGET_USER = 'user';

    public const TARGET_ROLE = 'role';

    public const TARGET_SEMUA = 'semua';

    public const TARGET_KEGIATAN = 'kegiatan';

    public const TARGET_OPTIONS = [
        self::TARGET_USER => '1 Pengguna',
        self::TARGET_ROLE => '1 Role',
        self::TARGET_KEGIATAN => 'Peserta Kegiatan',
        self::TARGET_SEMUA => 'Semua Pengguna',
    ];

    public const PESERTA_TERDAFTAR = 'terdaftar';

    public const PESERTA_HADIR = 'hadir';

    public const PESERTA_TIDAK_HADIR = 'tidak_hadir';

    /**
     * Kelompok peserta kegiatan yang dapat dipilih sebagai penerima.
     */
    public const PESERTA_OPTIONS = [
        self::PESERTA_TERDAFTAR => 'Semua peserta terdaftar',
        self::PESERTA_HADIR => 'Hanya yang hadir',
        self::PESERTA_TIDAK_HADIR => 'Hanya yang tidak hadir',
    ];

    /**
     * Status pendaftaran (PBI-05) yang termasuk tiap kelompok peserta.
     * Pendaftaran yang dibatalkan tidak pernah menerima notifikasi.
     */
    public const STATUS_PENDAFTARAN_PESERTA = [
        self::PESERTA_TERDAFTAR => [
            PendaftaranKegiatan::STATUS_AKTIF,
            PendaftaranKegiatan::STATUS_HADIR,
            PendaftaranKegiatan::STATUS_TIDAK_HADIR,
        ],
        self::PESERTA_HADIR => [PendaftaranKegiatan::STATUS_HADIR],
        self::PESERTA_TIDAK_HADIR => [PendaftaranKegiatan::STATUS_TIDAK_HADIR],
    ];

    public const STATUS_TERJADWAL = 'terjadwal';

    public const STATUS_TERKIRIM = 'terkirim';

    public const STATUS_OPTIONS = [
        self::STATUS_TERJADWAL => 'Terjadwal',
        self::STATUS_TERKIRIM => 'Terkirim',
    ];

    protected $table = 'notifikasi_sistem';

    protected $primaryKey = 'notifikasi_sistem_id';

    protected $fillable = [
        'dibuat_oleh',
        'judul',
        'pesan',
        'target',
        'target_user_id',
        'target_role_id',
        'target_kegiatan_id',
        'target_status_peserta',
        'status',
        'jadwal_kirim',
        'terkirim_at',
        'jumlah_penerima',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jadwal_kirim' => 'datetime',
            'terkirim_at' => 'datetime',
            'jumlah_penerima' => 'integer',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh', 'user_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id', 'user_id');
    }

    public function targetRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'target_role_id', 'role_id');
    }

    public function targetKegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanEdukasi::class, 'target_kegiatan_id', 'kegiatan_id');
    }

    /**
     * Salinan notifikasi per penerima.
     */
    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'notifikasi_sistem_id', 'notifikasi_sistem_id');
    }

    /**
     * Kiriman terjadwal yang waktunya sudah tiba.
     */
    public function scopeJatuhTempo(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_TERJADWAL)
            ->whereNotNull('jadwal_kirim')
            ->where('jadwal_kirim', '<=', now());
    }

    public function sudahTerkirim(): bool
    {
        return $this->status === self::STATUS_TERKIRIM;
    }

    public function statusLabel(): string
    {
        return self::STATUS_OPTIONS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadgeVariant(): string
    {
        return $this->sudahTerkirim() ? 'success' : 'warning';
    }

    public function targetLabel(): string
    {
        return match ($this->target) {
            self::TARGET_USER => 'Pengguna: '.($this->targetUser?->nama_tampilan ?? 'akun tidak ditemukan'),
            self::TARGET_ROLE => 'Role: '.($this->targetRole?->nama_role ?? 'role tidak ditemukan'),
            self::TARGET_KEGIATAN => (self::PESERTA_OPTIONS[$this->target_status_peserta] ?? 'Peserta')
                .' — '.($this->targetKegiatan?->judul ?? 'kegiatan tidak ditemukan'),
            self::TARGET_SEMUA => 'Semua pengguna aktif',
            default => '-',
        };
    }
}
