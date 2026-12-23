<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar bersama untuk Store/UpdateLogPenangananRequest: otorisasi, aturan aktivitas dan waktu, serta pesannya.
 */
abstract class LogPenangananRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ! $user->isPelapor()
            && ($user->isAdminKasus() || $user->isKonselor());
    }

    /**
     * @return array<string, mixed>
     */
    protected function aturanAktivitas(): array
    {
        return [
            'aktivitas' => ['required', 'string', 'min:5', 'max:5000'],
            'waktu' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function pesanAktivitas(): array
    {
        return [
            'aktivitas.required' => 'Catatan aktivitas penanganan wajib diisi.',
            'aktivitas.string' => 'Catatan aktivitas harus berupa teks yang valid.',
            'aktivitas.min' => 'Catatan aktivitas minimal 5 karakter agar informatif.',
            'aktivitas.max' => 'Catatan aktivitas maksimal 5000 karakter.',
            'waktu.date' => 'Format waktu aktivitas tidak valid.',
            'waktu.before_or_equal' => 'Waktu aktivitas tidak boleh berada di masa depan.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function atributAktivitas(): array
    {
        return [
            'aktivitas' => 'catatan aktivitas',
            'waktu' => 'waktu aktivitas',
        ];
    }
}
