<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar bersama untuk Store/UpdateStatusKasusRequest: otorisasi, aturan deskripsi, dan pesan yang sama.
 * Subkelas hanya menentukan aturan keunikan nama_status.
 */
abstract class StatusKasusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminKasus() || $this->user()?->hasPermission('kelola-status-kasus') ?? false;
    }

    /**
     * Aturan keunikan nama_status.
     */
    abstract protected function aturanUnikNama(): mixed;

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_status' => ['required', 'string', 'max:50', $this->aturanUnikNama()],
            'deskripsi' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_status.required' => 'Nama status kasus wajib diisi.',
            'nama_status.string' => 'Nama status kasus harus berupa teks.',
            'nama_status.max' => 'Nama status kasus tidak boleh lebih dari 50 karakter.',
            'nama_status.unique' => 'Nama status kasus sudah terdaftar.',
            'deskripsi.string' => 'Deskripsi status harus berupa teks.',
        ];
    }
}
