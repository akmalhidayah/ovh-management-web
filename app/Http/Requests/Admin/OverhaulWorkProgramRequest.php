<?php

namespace App\Http\Requests\Admin;

use App\Models\OverhaulWorkProgram;

/**
 * Tambah program kerja: satu tahun/pabrik/area dengan satu atau beberapa pekerjaan ("Tambah baris").
 * Ubah program kerja: satu pekerjaan.
 */
class OverhaulWorkProgramRequest extends OverhaulPlanningWriteRequest
{
    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'year' => ['required', 'integer', 'between:2000,2199'],
            'plant' => ['required', 'string', 'max:160'],
            'area' => ['required', 'string', 'max:160'],
            'descriptions' => [$creating ? 'required' : 'prohibited', 'array', 'min:1', 'max:'.OverhaulWorkProgram::MAX_ITEMS],
            'descriptions.*' => ['required', 'string', 'max:'.OverhaulWorkProgram::MAX_LENGTH],
            'description' => [$creating ? 'prohibited' : 'required', 'string', 'max:'.OverhaulWorkProgram::MAX_LENGTH],
        ];
    }

    public function messages(): array
    {
        return [
            'year.required' => 'Tahun wajib diisi.',
            'year.between' => 'Tahun harus antara 2000 dan 2199.',
            'plant.required' => 'Pabrik wajib diisi.',
            'area.required' => 'Area wajib diisi.',
            'descriptions.required' => 'Isi minimal satu pekerjaan.',
            'descriptions.max' => 'Maksimal '.OverhaulWorkProgram::MAX_ITEMS.' pekerjaan sekali simpan.',
            'descriptions.*.required' => 'Baris pekerjaan tidak boleh kosong.',
            'descriptions.*.max' => 'Pekerjaan maksimal '.OverhaulWorkProgram::MAX_LENGTH.' karakter.',
            'description.required' => 'Isi pekerjaan wajib diisi.',
            'description.max' => 'Pekerjaan maksimal '.OverhaulWorkProgram::MAX_LENGTH.' karakter.',
        ];
    }
}
