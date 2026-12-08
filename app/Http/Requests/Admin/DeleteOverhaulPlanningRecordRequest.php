<?php

namespace App\Http\Requests\Admin;

/**
 * Aksi tanpa input (hapus catatan/program kerja, konfirmasi program kerja): hanya pemeriksaan hak ubah.
 */
class DeleteOverhaulPlanningRecordRequest extends OverhaulPlanningWriteRequest
{
    public function rules(): array
    {
        return [];
    }
}
