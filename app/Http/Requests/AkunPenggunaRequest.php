<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi pembuatan dan perubahan akun pengguna oleh Admin Kasus (FR-07).
 * Saat mengubah akun sendiri, peran dan status tidak boleh diubah supaya admin tidak mengunci dirinya.
 */
class AkunPenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user');

        return $target
            ? (bool) $this->user()?->can('update', $target)
            : (bool) $this->user()?->can('create', User::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->route('user');

        return [
            'nama_tampilan' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($target?->user_id, 'user_id'),
            ],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'role_id')],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'password' => [
                $target ? 'nullable' : 'required',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
        ];
    }

    public function withValidator($validator): void
    {
        /** @var User|null $target */
        $target = $this->route('user');

        if (! $target) {
            return;
        }

        $validator->after(function ($validator) use ($target) {
            if ((int) $target->user_id === (int) $this->user()->user_id) {
                if ((int) $this->input('role_id') !== (int) $target->role_id) {
                    $validator->errors()->add('role_id', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
                }
                if ($this->input('status') !== $target->status) {
                    $validator->errors()->add('status', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
                }
            }

            if ($target->konselor()->exists() && (int) $this->input('role_id') !== (int) $target->role_id) {
                $validator->errors()->add('role_id', 'Akun ini sudah punya profil konselor, sehingga perannya tidak dapat diubah.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'nama_tampilan' => 'nama tampilan',
            'email' => 'email',
            'role_id' => 'peran',
            'status' => 'status',
            'password' => 'kata sandi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ];
    }

    /**
     * Daftar peran untuk dropdown.
     *
     * @return array<int, string>
     */
    public static function opsiPeran(): array
    {
        return Role::query()->orderBy('role_id')->pluck('nama_role', 'role_id')->all();
    }
}
