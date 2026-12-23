<?php

namespace App\Http\Requests;

use App\Models\LaporanKasus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * FR-15: keputusan Admin Kasus atas laporan (setujui, tolak, selesai, tindak lanjut).
 */
class UbahStatusLaporanRequest extends FormRequest
{
    public const AKSI_STATUS = [
        'setujui' => 'Proses',
        'tolak' => 'Ditolak',
        'selesai' => 'Selesai',
        'tindak_lanjut' => 'Proses',
    ];

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdminKasus();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var LaporanKasus $laporan */
        $laporan = $this->route('laporan');

        return [
            'aksi' => ['bail', 'required', 'string', Rule::in(array_keys(self::AKSI_STATUS))],
            'petugas_id' => [
                Rule::requiredIf(fn () => $this->input('aksi') === 'setujui' && $laporan->penangananKasus === null),
                'nullable',
                'integer',
                Rule::exists('users', 'user_id')->where('status', 'aktif')
                    ->whereIn('role_id', \App\Models\Role::query()->whereIn('nama_role', ['Admin Kasus', 'Konselor'])->pluck('role_id')->all()),
            ],
            'catatan' => [
                Rule::requiredIf(fn () => in_array($this->input('aksi'), ['tolak', 'tindak_lanjut'], true)),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'aksi.required' => 'Pilih keputusan untuk laporan ini.',
            'aksi.in' => 'Keputusan yang dipilih tidak dikenali.',
            'petugas_id.required' => 'Pilih konselor atau petugas yang akan menangani laporan.',
            'petugas_id.exists' => 'Petugas yang dipilih tidak ditemukan atau tidak aktif.',
            'catatan.required' => 'Tuliskan alasan atau catatan tindak lanjut.',
            'catatan.max' => 'Catatan maksimal 2.000 karakter.',
        ];
    }

    public function statusTujuan(): string
    {
        return self::AKSI_STATUS[$this->validated('aksi')];
    }
}
