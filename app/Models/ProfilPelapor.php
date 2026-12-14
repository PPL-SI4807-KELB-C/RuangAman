<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ProfilPelapor extends Model
{
    protected $table = 'profil_pelapor';

    protected $primaryKey = 'profil_id';

    protected $fillable = [
        'user_id',
        'alias',
        'kontak_opsional',
        'preferensi_anonim',
    ];

    protected function casts(): array
    {
        return [
            'preferensi_anonim' => 'boolean',
        ];
    }

    /**
     * Membuat alias bawaan "Pelapor-XXXX" yang belum dipakai pelapor lain (PBI-17).
     */
    public static function buatAliasBawaan(): string
    {
        do {
            $alias = 'Pelapor-'.Str::upper(Str::random(4));
        } while (static::query()->where('alias', $alias)->exists());

        return $alias;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
