<?php

namespace App\Http\Requests;

use App\Models\JadwalKonseling;
use Illuminate\Validation\Rule;

class UpdateJadwalKonselingRequest extends JadwalKonselingRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = $this->baseRules();
        $rules['status'] = ['nullable', Rule::in(array_keys(JadwalKonseling::STATUS_OPTIONS))];

        return $rules;
    }
}
