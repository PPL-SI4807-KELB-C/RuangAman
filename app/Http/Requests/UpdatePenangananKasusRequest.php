<?php

namespace App\Http\Requests;

use App\Models\PenangananKasus;
use Illuminate\Validation\Rule;

class UpdatePenangananKasusRequest extends PenangananKasusRequest
{
    protected function aturanUnikLaporan(): mixed
    {
        /** @var PenangananKasus|int|string|null $penanganan */
        $penanganan = $this->route('penangananKasus') ?? $this->route('penanganan_kasus') ?? $this->route('penanganan_kasu');
        $penangananId = $penanganan instanceof PenangananKasus ? $penanganan->penanganan_id : $penanganan;

        return Rule::unique('penanganan_kasus', 'laporan_id')->ignore($penangananId, 'penanganan_id');
    }

    protected function pesanUnikLaporan(): string
    {
        return 'Laporan kasus ini sudah ditugaskan pada penanganan lain.';
    }
}
