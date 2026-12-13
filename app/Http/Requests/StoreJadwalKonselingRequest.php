<?php

namespace App\Http\Requests;

class StoreJadwalKonselingRequest extends JadwalKonselingRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = $this->baseRules();
        $rules['tanggal'] = ['required', 'date', 'after_or_equal:today'];

        return $rules;
    }
}
