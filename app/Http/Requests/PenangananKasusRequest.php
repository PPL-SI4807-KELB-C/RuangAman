<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dasar bersama untuk Store/UpdatePenangananKasusRequest: otorisasi, aturan, dan pesan yang sama.
 * Subkelas hanya menentukan aturan keunikan laporan_id dan pesannya.
 */
abstract class PenangananKasusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminKasus() || $this->user()?->hasPermission('kelola-penugasan-kasus') ?? false;
    }

    /**
     * Aturan keunikan laporan_id (satu laporan hanya punya satu penugasan).
     */
    abstract protected function aturanUnikLaporan(): mixed;

    /**
     * Pesan saat laporan_id sudah punya penugasan.
     */
    abstract protected function pesanUnikLaporan(): string;

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'laporan_id' => [
                'required',
                'integer',
                Rule::exists('laporan_kasus', 'laporan_id')->whereNull('deleted_at'),
                $this->aturanUnikLaporan(),
            ],
            'petugas_id' => [
                'required',
                'integer',
                'exists:users,user_id',
            ],
            'tanggal_mulai' => [
                'required',
                'date',
            ],
            'tanggal_selesai' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
            'catatan' => [
                'nullable',
                'string',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'laporan_id.required' => 'Laporan kasus wajib dipilih.',
            'laporan_id.integer' => 'ID laporan kasus harus berupa angka.',
            'laporan_id.exists' => 'Laporan kasus yang dipilih tidak valid atau tidak ditemukan.',
            'laporan_id.unique' => $this->pesanUnikLaporan(),
            'petugas_id.required' => 'Petugas atau konselor wajib dipilih.',
            'petugas_id.integer' => 'ID petugas harus berupa angka.',
            'petugas_id.exists' => 'Petugas yang dipilih tidak ditemukan dalam sistem.',
            'tanggal_mulai.required' => 'Tanggal mulai penanganan wajib diisi.',
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'catatan.string' => 'Catatan penanganan harus berupa teks.',
        ];
    }
}
