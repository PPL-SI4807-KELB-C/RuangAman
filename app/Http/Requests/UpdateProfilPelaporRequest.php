<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfilPelaporRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isPelapor();
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Alias unik antarpelapor agar petugas tidak tertukar saat menangani laporan.
            'alias' => [
                'required', 'string', 'max:100',
                Rule::unique('profil_pelapor', 'alias')->ignore($this->user()?->user_id, 'user_id'),
            ],
            'kontak_opsional' => ['nullable', 'string', 'max:100'],
            'preferensi_anonim' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'alias.unique' => 'Alias ini sudah dipakai pelapor lain. Silakan pilih alias lain.',
        ];
    }

    public function attributes(): array
    {
        return [
            'alias' => 'alias',
            'kontak_opsional' => 'kontak tambahan',
            'preferensi_anonim' => 'preferensi mode anonim',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'alias' => is_string($this->alias) ? trim($this->alias) : $this->alias,
            'preferensi_anonim' => $this->boolean('preferensi_anonim'),
        ]);
    }
}
