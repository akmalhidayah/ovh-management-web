<?php

namespace App\Http\Requests\Admin;

use App\Models\OverhaulNote;
use Illuminate\Validation\Rule;

class OverhaulNoteRequest extends OverhaulPlanningWriteRequest
{
    public function rules(): array
    {
        return [
            // Konteks (tab) hanya ditentukan saat membuat catatan.
            'context' => [$this->isMethod('post') ? 'required' : 'prohibited', 'string', Rule::in(OverhaulNote::CONTEXTS)],
            'note_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2199-12-31'],
            'body' => ['required', 'string', 'max:'.OverhaulNote::MAX_LENGTH],
        ];
    }

    public function messages(): array
    {
        return [
            'context.in' => 'Tab catatan tidak dikenal.',
            'note_date.required' => 'Tanggal catatan wajib diisi.',
            'note_date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'body.required' => 'Isi catatan wajib diisi.',
            'body.max' => 'Catatan maksimal '.OverhaulNote::MAX_LENGTH.' karakter.',
        ];
    }
}
