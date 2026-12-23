<?php

namespace App\Http\Requests;

use App\Models\JadwalKonseling;
use App\Models\Konselor;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class JadwalKonselingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->isAdminKasus() || ($user->isKonselor() && $user->hasPermission('kelola-jadwal-konseling')));
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        if (! $this->user()?->isAdminKasus() && $this->user()?->isKonselor()) {
            $updates['konselor_id'] = $this->user()->konselor?->konselor_id;
        }

        foreach (['waktu_mulai', 'waktu_selesai'] as $field) {
            if (is_array($this->input($field))) {
                continue; // ditolak oleh rules()
            }

            $value = trim((string) $this->input($field, ''));
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) === 1) {
                $updates[$field] = $value.':00';
            } elseif ($value !== '') {
                $updates[$field] = $value;
            }
        }

        if ($this->has('lokasi_atau_tautan') && ! is_array($this->input('lokasi_atau_tautan'))) {
            $lokasi = trim((string) $this->input('lokasi_atau_tautan', ''));
            $updates['lokasi_atau_tautan'] = $lokasi === '' ? null : $lokasi;
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseRules(): array
    {
        return [
            'konselor_id' => ['required', 'integer', 'exists:konselor,konselor_id'],
            'tanggal' => ['required', 'date'],
            'waktu_mulai' => ['bail', 'required', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'waktu_selesai' => ['bail', 'required', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'metode' => ['required', Rule::in(array_keys(JadwalKonseling::METODE_OPTIONS))],
            'lokasi_atau_tautan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'konselor_id.required' => 'Konselor pendamping wajib dipilih.',
            'konselor_id.exists' => 'Profil konselor yang dipilih tidak valid.',
            'tanggal.required' => 'Tanggal jadwal konseling wajib diisi.',
            'tanggal.date' => 'Format tanggal jadwal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal slot baru minimal harus hari ini atau setelahnya.',
            'waktu_mulai.required' => 'Waktu mulai sesi wajib diisi.',
            'waktu_mulai.regex' => 'Format waktu mulai harus valid (contoh: 09:00).',
            'waktu_selesai.required' => 'Waktu selesai sesi wajib diisi.',
            'waktu_selesai.regex' => 'Format waktu selesai harus valid (contoh: 10:00).',
            'metode.required' => 'Metode layanan konseling wajib dipilih.',
            'metode.in' => 'Metode layanan harus "online" atau "offline".',
            'lokasi_atau_tautan.max' => 'Lokasi atau tautan maksimal 500 karakter.',
            'status.in' => 'Status jadwal tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'konselor_id' => 'konselor',
            'tanggal' => 'tanggal jadwal',
            'waktu_mulai' => 'waktu mulai',
            'waktu_selesai' => 'waktu selesai',
            'metode' => 'metode layanan',
            'lokasi_atau_tautan' => 'lokasi atau tautan',
            'status' => 'status jadwal',
        ];
    }

    protected function jadwalIdSaatIni(): ?int
    {
        $jadwal = $this->route('jadwalKonseling');

        if ($jadwal instanceof JadwalKonseling) {
            return (int) $jadwal->jadwal_id;
        }

        return is_numeric($jadwal) ? (int) $jadwal : null;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $tanggal = (string) $this->input('tanggal');
            $waktuMulai = (string) $this->input('waktu_mulai');
            $waktuSelesai = (string) $this->input('waktu_selesai');
            $konselorId = (int) $this->input('konselor_id');

            $mulai = Carbon::parse("{$tanggal} {$waktuMulai}");
            $selesai = Carbon::parse("{$tanggal} {$waktuSelesai}");

            if ($selesai->lessThanOrEqualTo($mulai)) {
                $validator->errors()->add('waktu_selesai', 'Waktu selesai harus lebih lambat daripada waktu mulai.');

                return;
            }

            $ignoreId = $this->jadwalIdSaatIni();

            $duplikat = JadwalKonseling::query()
                ->where('konselor_id', $konselorId)
                ->whereDate('tanggal', $tanggal)
                ->where('waktu_mulai', $waktuMulai)
                ->when($ignoreId !== null, fn ($q) => $q->where('jadwal_id', '!=', $ignoreId))
                ->exists();

            if ($duplikat) {
                $validator->errors()->add('waktu_mulai', 'Konselor sudah memiliki slot jadwal pada tanggal dan waktu mulai tersebut.');
            }

            $konselor = Konselor::query()->find($konselorId);
            $existingJadwal = $this->route('jadwalKonseling');
            $fallbackStatus = $existingJadwal instanceof JadwalKonseling
                ? $existingJadwal->status
                : JadwalKonseling::STATUS_TERSEDIA;
            $statusInput = (string) ($this->input('status') ?: $fallbackStatus);

            if ($konselor && ($ignoreId === null || $statusInput === JadwalKonseling::STATUS_TERSEDIA) && ! $konselor->bisaMenerimaJadwal()) {
                $validator->errors()->add('konselor_id', 'Konselor berstatus cuti atau nonaktif tidak dapat menerima slot jadwal tersedia.');
            }
        });
    }
}
