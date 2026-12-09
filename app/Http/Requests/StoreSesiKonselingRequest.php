<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

class StoreSesiKonselingRequest extends FormRequest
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
            'jadwal_id' => ['required', 'integer', 'exists:jadwal_konseling,jadwal_id', 'unique:sesi_konseling,jadwal_id'],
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
            'jadwal_id.required' => 'Jadwal konseling wajib dipilih.',
            'jadwal_id.integer' => 'Jadwal konseling tidak valid.',
            'jadwal_id.exists' => 'Jadwal konseling yang dipilih tidak ditemukan.',
            'jadwal_id.unique' => 'Jadwal konseling tersebut sudah memiliki catatan sesi.',
            'catatan.required' => 'Catatan sesi konseling wajib diisi.',
            'catatan.min' => 'Catatan sesi konseling minimal 10 karakter.',
            'hasil.required' => 'Rekomendasi / hasil tindak lanjut wajib diisi.',
            'hasil.min' => 'Rekomendasi / hasil tindak lanjut minimal 10 karakter.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->user();
            if ($user && ! $user->isAdminKasus() && $user->isKonselor()) {
                $profilKonselorId = $user->konselor?->konselor_id;
                $jadwalKonselorId = DB::table('jadwal_konseling')
                    ->where('jadwal_id', $this->input('jadwal_id'))
                    ->value('konselor_id');

                if ($profilKonselorId === null || (int) $jadwalKonselorId !== (int) $profilKonselorId) {
                    $validator->errors()->add('jadwal_id', 'Anda hanya dapat mencatat sesi untuk jadwal konseling milik Anda sendiri.');
                }
            }
        });
    }
}
