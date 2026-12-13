<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSesiKonselingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->isAdminKasus() || ($user->isKonselor() && $user->hasPermission('kelola-sesi-konseling')));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'min:10'],
            'hasil' => ['required', 'string', 'min:10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan.required' => 'Catatan sesi konseling wajib diisi.',
            'catatan.min' => 'Catatan sesi konseling minimal 10 karakter.',
            'hasil.required' => 'Rekomendasi / hasil tindak lanjut wajib diisi.',
            'hasil.min' => 'Rekomendasi / hasil tindak lanjut minimal 10 karakter.',
        ];
    }
}
