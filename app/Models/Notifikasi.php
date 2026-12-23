<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PBI-18: Notifikasi in-app untuk kejadian spesifik (bukan broadcast pengumuman).
 */
class Notifikasi extends Model
{
    public const TIPE_STATUS_BERUBAH = 'status_berubah';

    public const TIPE_PENUGASAN_KASUS = 'penugasan_kasus';

    public const TIPE_JADWAL_KONSELING = 'jadwal_konseling';

    public const TIPE_KEGIATAN = 'kegiatan_diterima';

    public const TIPE_SISTEM = 'sistem';

    /**
     * Label tampilan untuk setiap tipe notifikasi.
     *
     * @var array<string, string>
     */
    public const LABEL_TIPE = [
        self::TIPE_STATUS_BERUBAH => 'Status Kasus',
        self::TIPE_PENUGASAN_KASUS => 'Penugasan Kasus',
        self::TIPE_JADWAL_KONSELING => 'Jadwal Konseling',
        self::TIPE_KEGIATAN => 'Kegiatan Edukasi',
        self::TIPE_SISTEM => 'Notifikasi Sistem',
    ];

    /**
     * Path ikon SVG (outline 24px) untuk setiap tipe notifikasi.
     *
     * @var array<string, string>
     */
    public const IKON_TIPE = [
        self::TIPE_STATUS_BERUBAH => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        self::TIPE_PENUGASAN_KASUS => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        self::TIPE_JADWAL_KONSELING => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        self::TIPE_KEGIATAN => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2',
    ];

    public const IKON_DEFAULT = 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9';

    /**
     * Tabel notifikasi hanya memiliki created_at.
     */
    public const UPDATED_AT = null;

    protected $table = 'notifikasi';

    protected $primaryKey = 'notifikasi_id';

    protected $fillable = [
        'user_id',
        'notifikasi_sistem_id',
        'judul',
        'pesan',
        'tipe',
        'read_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function notifikasiSistem(): BelongsTo
    {
        return $this->belongsTo(NotifikasiSistem::class, 'notifikasi_sistem_id', 'notifikasi_sistem_id');
    }

    public function scopeMilik(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->user_id);
    }

    public function scopeBelumDibaca(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeSudahDibaca(Builder $query): Builder
    {
        return $query->whereNotNull('read_at');
    }

    public function sudahDibaca(): bool
    {
        return $this->read_at !== null;
    }

    public function ikonTipe(): string
    {
        return self::IKON_TIPE[$this->tipe] ?? self::IKON_DEFAULT;
    }

    public function labelTipe(): string
    {
        return self::LABEL_TIPE[$this->tipe] ?? ucwords(str_replace('_', ' ', (string) $this->tipe));
    }
}
