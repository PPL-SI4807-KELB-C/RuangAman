<?php

namespace App\Http\Requests;

class UpdateSesiKonselingRequest extends SesiKonselingRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->aturanCatatan();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->pesanCatatan();
    }
}
