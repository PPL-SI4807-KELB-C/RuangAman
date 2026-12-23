<?php

namespace App\Http\Requests;

use App\Models\StatusKasus;
use Illuminate\Validation\Rule;

class UpdateStatusKasusRequest extends StatusKasusRequest
{
    protected function aturanUnikNama(): mixed
    {
        /** @var StatusKasus|int|string|null $statusKasus */
        $statusKasus = $this->route('statusKasus') ?? $this->route('status_kasus') ?? $this->route('status_kasu');
        $statusId = $statusKasus instanceof StatusKasus ? $statusKasus->status_id : $statusKasus;

        return Rule::unique('status_kasus', 'nama_status')->ignore($statusId, 'status_id');
    }
}
