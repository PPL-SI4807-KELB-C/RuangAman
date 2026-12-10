<?php

namespace App\Http\Requests;

use App\Models\FeedbackArtikel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkModerasiFeedbackArtikelRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->input('aksi') === 'hapus') {
            return $this->user()?->can('deleteAny', FeedbackArtikel::class) ?? false;
        }

        return $this->user()?->can('moderateAny', FeedbackArtikel::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'aksi' => ['required', Rule::in(['setujui', 'tolak', 'hapus'])],
            'feedback_ids' => ['required', 'array', 'min:1'],
            'feedback_ids.*' => ['integer', 'distinct', 'exists:feedback_artikel,feedback_id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'aksi.required' => 'Aksi moderasi massal wajib dipilih.',
            'aksi.in' => 'Aksi moderasi massal tidak valid.',
            'feedback_ids.required' => 'Pilih minimal satu feedback untuk diproses.',
            'feedback_ids.array' => 'Daftar feedback yang dipilih tidak valid.',
            'feedback_ids.min' => 'Pilih minimal satu feedback untuk diproses.',
            'feedback_ids.*.integer' => 'Identitas feedback harus berupa angka.',
            'feedback_ids.*.distinct' => 'Terdapat pilihan feedback yang duplikat.',
            'feedback_ids.*.exists' => 'Sebagian feedback yang dipilih tidak ditemukan.',
        ];
    }
}
