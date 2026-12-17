<?php

namespace App\Http\Requests;

class UpdateLogPenangananRequest extends LogPenangananRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->aturanAktivitas();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->pesanAktivitas();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->atributAktivitas();
    }
}
