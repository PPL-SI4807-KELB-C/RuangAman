<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class JadwalKonseling extends Model
{
    use HasFactory;

    public const STATUS_TERSEDIA = 'tersedia';

    public const STATUS_DIPESAN = 'dipesan';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const STATUS_OPTIONS = [
        self::STATUS_TERSEDIA => 'Tersedia',
        self::STATUS_DIPESAN => 'Dipesan',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_DIBATALKAN => 'Dibatalkan',
    ];

    public const METODE_ONLINE = 'online';

    public const METODE_OFFLINE = 'offline';

    public const METODE_OPTIONS = [
        self::METODE_ONLINE => 'Online (Video/Telekonseling)',
        self::METODE_OFFLINE => 'Offline (Tatap Muka)',
    ];

    protected $table = 'jadwal_konseling';

    protected $primaryKey = 'jadwal_id';

    protected $fillable = [
        'konselor_id',
        'user_id',
        'tanggal',
        'waktu_mulai',
        'waktu_selesai',
        'metode',
        'lokasi_atau_tautan',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'jadwal_id';
    }

    /**
     * Konselor pemilik slot jadwal ini.
     */
    public function konselor(): BelongsTo
    {
        return $this->belongsTo(Konselor::class, 'konselor_id', 'konselor_id');
    }

    /**
     * Pelapor yang memesan slot jadwal ini (null jika belum dipesan).
     */
    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * Scope hanya slot berstatus tersedia dan belum memiliki pemesan.
     */
    public function scopeTersedia(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_TERSEDIA)
            ->whereNull('user_id');
    }

    /**
     * Scope slot mendatang yang belum lewat waktu mulainya.
     */
    public function scopeMendatang(Builder $query): Builder
    {
        $today = now()->toDateString();
        $nowTime = now()->format('H:i:s');

        return $query->where(function (Builder $sub) use ($today, $nowTime): void {
            $sub->whereDate('tanggal', '>', $today)
                ->orWhere(function (Builder $sameDay) use ($today, $nowTime): void {
                    $sameDay->whereDate('tanggal', $today)
                        ->where('waktu_mulai', '>', $nowTime);
                });
        });
    }

    /**
     * Scope katalog publik pelapor: slot tersedia, mendatang, dari konselor aktif.
     */
    public function scopeAktifUntukKatalog(Builder $query): Builder
    {
        return $query
            ->tersedia()
            ->mendatang()
            ->whereHas('konselor', fn (Builder $q) => $q->aktif());
    }

    public function waktuMulaiCarbon(): Carbon
    {
        return Carbon::parse($this->tanggal->format('Y-m-d').' '.$this->waktu_mulai);
    }

    public function waktuSelesaiCarbon(): Carbon
    {
        return Carbon::parse($this->tanggal->format('Y-m-d').' '.$this->waktu_selesai);
    }

    public function waktuMulaiRingkas(): string
    {
        return substr((string) $this->waktu_mulai, 0, 5);
    }

    public function waktuSelesaiRingkas(): string
    {
        return substr((string) $this->waktu_selesai, 0, 5);
    }

    public function rentangWaktuLabel(): string
    {
        return $this->waktuMulaiRingkas().'–'.$this->waktuSelesaiRingkas().' WIB';
    }

    public function sudahDimulai(): bool
    {
        return $this->waktuMulaiCarbon()->isPast();
    }

    public function bisaDipesan(): bool
    {
        return $this->status === self::STATUS_TERSEDIA
            && $this->user_id === null
            && ! $this->sudahDimulai()
            && ($this->konselor?->bisaMenerimaJadwal() ?? false);
    }

    public function bisaDibatalkanPelapor(): bool
    {
        return $this->status === self::STATUS_DIPESAN
            && $this->user_id !== null
            && ! $this->sudahDimulai();
    }

    public function bisaDibatalkanPetugas(): bool
    {
        return in_array($this->status, [self::STATUS_TERSEDIA, self::STATUS_DIPESAN], true);
    }

    public function bisaDiselesaikan(): bool
    {
        return $this->status === self::STATUS_DIPESAN && $this->user_id !== null;
    }

    public function hasSesiKonseling(): bool
    {
        if (! $this->exists) {
            return false;
        }

        return DB::table('sesi_konseling')
            ->where('jadwal_id', $this->jadwal_id)
            ->exists();
    }

    public function bisaDihapusPermanen(): bool
    {
        return in_array($this->status, [self::STATUS_TERSEDIA, self::STATUS_DIBATALKAN], true)
            && $this->user_id === null
            && ! $this->hasSesiKonseling();
    }

    /**
     * Alias pelapor pemesan untuk ditampilkan kepada Admin/Konselor tanpa membocorkan email.
     */
    public function namaPemesan(): string
    {
        if (! $this->user_id) {
            return 'Belum dipesan';
        }

        return $this->pelapor?->profilPelapor?->alias
            ?: ($this->pelapor?->nama_tampilan ?? 'Pelapor #'.$this->user_id);
    }

    public function statusLabel(): string
    {
        return self::STATUS_OPTIONS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadgeVariant(): string
    {
        return match ($this->status) {
            self::STATUS_TERSEDIA => 'success',
            self::STATUS_DIPESAN => 'info',
            self::STATUS_SELESAI => 'slate',
            self::STATUS_DIBATALKAN => 'danger',
            default => 'slate',
        };
    }

    public function metodeLabel(): string
    {
        return $this->metode === self::METODE_ONLINE ? 'Online' : 'Offline';
    }

    public function metodeBadgeVariant(): string
    {
        return $this->metode === self::METODE_ONLINE ? 'info' : 'brand';
    }
}
