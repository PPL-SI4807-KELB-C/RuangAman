<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar bersama untuk Store/UpdateSesiKonselingRequest: otorisasi, aturan catatan dan hasil, serta pesannya.
 */
abstract class SesiKonselingRequest extends FormRequest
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
    protected function aturanCatatan(): array
    {
        return [
            'catatan' => ['required', 'string', 'min:10', 'max:10000'],
            'hasil' => ['required', 'string', 'min:10', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function pesanCatatan(): array
    {
        return [
            'catatan.required' => 'Catatan sesi konseling wajib diisi.',
            'catatan.min' => 'Catatan sesi konseling minimal 10 karakter.',
            'catatan.max' => 'Catatan sesi konseling maksimal 10.000 karakter.',
            'hasil.required' => 'Rekomendasi / hasil tindak lanjut wajib diisi.',
            'hasil.min' => 'Rekomendasi / hasil tindak lanjut minimal 10 karakter.',
            'hasil.max' => 'Rekomendasi / hasil tindak lanjut maksimal 10.000 karakter.',
        ];
    }
}
