<?php

namespace App\Http\Requests;

use App\Models\PenangananKasus;
use App\Models\SesiKonseling;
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

    protected function prepareForValidation(): void
    {
        $updates = [];

        if (! $this->user()?->isAdminKasus() && $this->user()?->isKonselor()) {
            $updates['konselor_id'] = $this->user()->konselor?->konselor_id;
        }

        if ($this->has('jadwal_id') && trim((string) $this->input('jadwal_id')) === '') {
            $updates['jadwal_id'] = null;
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'laporan_id' => ['required', 'integer', 'exists:laporan_kasus,laporan_id'],
            'konselor_id' => ['required', 'integer', 'exists:konselor,konselor_id'],
            'jadwal_id' => ['nullable', 'integer', 'exists:jadwal_konseling,jadwal_id'],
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
            'laporan_id.required' => 'Laporan kasus terkait wajib dipilih.',
            'laporan_id.integer' => 'Laporan kasus tidak valid.',
            'laporan_id.exists' => 'Laporan kasus yang dipilih tidak ditemukan.',
            'konselor_id.required' => 'Konselor penangan wajib dipilih.',
            'konselor_id.integer' => 'Konselor penangan tidak valid.',
            'konselor_id.exists' => 'Profil konselor yang dipilih tidak ditemukan.',
            'jadwal_id.integer' => 'Jadwal konseling tidak valid.',
            'jadwal_id.exists' => 'Jadwal konseling yang dipilih tidak ditemukan.',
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
            $laporanId = (int) $this->input('laporan_id');
            $konselorId = (int) $this->input('konselor_id');

            if ($user && ! $user->isAdminKasus() && $user->isKonselor()) {
                $ditugaskan = PenangananKasus::query()
                    ->where('laporan_id', $laporanId)
                    ->where('petugas_id', $user->user_id)
                    ->exists();

                if (! $ditugaskan) {
                    $validator->errors()->add('laporan_id', 'Anda hanya dapat mencatat sesi untuk laporan kasus yang ditugaskan kepada Anda.');

                    return;
                }
            }

            $jadwalId = $this->input('jadwal_id');
            if ($jadwalId !== null) {
                $jadwal = DB::table('jadwal_konseling')
                    ->where('jadwal_id', (int) $jadwalId)
                    ->first();

                if ($jadwal) {
                    if ($jadwal->status !== 'dipesan') {
                        $validator->errors()->add('jadwal_id', 'Sesi konseling hanya dapat dicatat untuk jadwal yang sudah dipesan.');

                        return;
                    }

                    if ((string) $jadwal->tanggal > now()->toDateString()) {
                        $validator->errors()->add('jadwal_id', 'Sesi konseling hanya dapat dicatat untuk jadwal yang tanggalnya hari ini atau sudah lewat.');

                        return;
                    }

                    if (SesiKonseling::query()->where('jadwal_id', $jadwal->jadwal_id)->exists()) {
                        $validator->errors()->add('jadwal_id', 'Jadwal konseling tersebut sudah memiliki catatan sesi.');

                        return;
                    }

                    if ($user && ! $user->isAdminKasus() && (int) $jadwal->konselor_id !== $konselorId) {
                        $validator->errors()->add('jadwal_id', 'Anda hanya dapat memilih jadwal konseling milik Anda sendiri.');
                    }
                }
            }
        });
    }
}
