<?php

namespace App\Http\Requests;

class StoreLogPenangananRequest extends LogPenangananRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'penanganan_id' => ['required', 'integer', 'exists:penanganan_kasus,penanganan_id'],
            ...$this->aturanAktivitas(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'penanganan_id.required' => 'Kasus yang ditangani wajib dipilih.',
            'penanganan_id.integer' => 'ID penanganan kasus harus berupa angka yang valid.',
            'penanganan_id.exists' => 'Data penanganan kasus yang dipilih tidak ditemukan.',
            ...$this->pesanAktivitas(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'penanganan_id' => 'penanganan kasus',
            ...$this->atributAktivitas(),
        ];
    }
}
