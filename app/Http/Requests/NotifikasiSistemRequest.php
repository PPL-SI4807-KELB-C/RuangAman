<?php

namespace App\Http\Requests;

use App\Models\NotifikasiSistem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PBI-18: Validasi form notifikasi sistem (buat & ubah) oleh Admin Kasus.
 */
abstract class NotifikasiSistemRequest extends FormRequest
{
    public const KIRIM_SEKARANG = 'sekarang';

    public const KIRIM_TERJADWAL = 'terjadwal';

    public const WAKTU_KIRIM_OPTIONS = [
        self::KIRIM_SEKARANG => 'Kirim sekarang',
        self::KIRIM_TERJADWAL => 'Jadwalkan',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isAdminKasus();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'pesan' => ['required', 'string', 'min:5', 'max:2000'],
            'target' => ['required', Rule::in(array_keys(NotifikasiSistem::TARGET_OPTIONS))],
            'target_user_id' => [
                'nullable',
                Rule::requiredIf($this->input('target') === NotifikasiSistem::TARGET_USER),
                'integer',
                Rule::exists('users', 'user_id')->where('status', 'aktif'),
            ],
            'target_role_id' => [
                'nullable',
                Rule::requiredIf($this->input('target') === NotifikasiSistem::TARGET_ROLE),
                'integer',
                Rule::exists('roles', 'role_id'),
            ],
            'target_kegiatan_id' => [
                'nullable',
                Rule::requiredIf($this->input('target') === NotifikasiSistem::TARGET_KEGIATAN),
                'integer',
                Rule::exists('kegiatan_edukasi', 'kegiatan_id'),
            ],
            'target_status_peserta' => [
                'nullable',
                Rule::requiredIf($this->input('target') === NotifikasiSistem::TARGET_KEGIATAN),
                Rule::in(array_keys(NotifikasiSistem::PESERTA_OPTIONS)),
            ],
            'waktu_kirim' => ['required', Rule::in(array_keys(self::WAKTU_KIRIM_OPTIONS))],
            'jadwal_kirim' => [
                'nullable',
                Rule::requiredIf($this->input('waktu_kirim') === self::KIRIM_TERJADWAL),
                'date',
                'after:now',
            ],
        ];
    }

    /**
     * Data siap simpan: target yang tidak dipakai dikosongkan.
     *
     * @return array<string, mixed>
     */
    public function dataNotifikasi(): array
    {
        $data = $this->validated();
        $terjadwal = $data['waktu_kirim'] === self::KIRIM_TERJADWAL;
        $kegiatan = $data['target'] === NotifikasiSistem::TARGET_KEGIATAN;

        return [
            'judul' => $data['judul'],
            'pesan' => $data['pesan'],
            'target' => $data['target'],
            'target_user_id' => $data['target'] === NotifikasiSistem::TARGET_USER ? (int) $data['target_user_id'] : null,
            'target_role_id' => $data['target'] === NotifikasiSistem::TARGET_ROLE ? (int) $data['target_role_id'] : null,
            'target_kegiatan_id' => $kegiatan ? (int) $data['target_kegiatan_id'] : null,
            'target_status_peserta' => $kegiatan ? $data['target_status_peserta'] : null,
            'status' => NotifikasiSistem::STATUS_TERJADWAL,
            'jadwal_kirim' => $terjadwal ? $data['jadwal_kirim'] : null,
        ];
    }

    public function kirimSekarang(): bool
    {
        return $this->input('waktu_kirim') === self::KIRIM_SEKARANG;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul notifikasi wajib diisi.',
            'judul.max' => 'Judul notifikasi maksimal 150 karakter.',
            'pesan.required' => 'Isi pesan wajib diisi.',
            'pesan.min' => 'Isi pesan terlalu singkat, minimal 5 karakter.',
            'pesan.max' => 'Isi pesan maksimal 2000 karakter.',
            'target.required' => 'Target penerima wajib dipilih.',
            'target.in' => 'Target penerima tidak valid.',
            'target_user_id.required' => 'Pilih pengguna penerima.',
            'target_user_id.exists' => 'Pengguna penerima tidak ditemukan atau tidak aktif.',
            'target_role_id.required' => 'Pilih role penerima.',
            'target_role_id.exists' => 'Role penerima tidak ditemukan.',
            'target_kegiatan_id.required' => 'Pilih kegiatan yang pesertanya akan menerima notifikasi.',
            'target_kegiatan_id.exists' => 'Kegiatan tidak ditemukan.',
            'target_status_peserta.required' => 'Pilih kelompok peserta penerima.',
            'target_status_peserta.in' => 'Kelompok peserta tidak valid.',
            'waktu_kirim.required' => 'Pilih waktu pengiriman.',
            'jadwal_kirim.required' => 'Tentukan tanggal dan jam pengiriman.',
            'jadwal_kirim.after' => 'Jadwal kirim harus setelah waktu sekarang.',
        ];
    }
}
