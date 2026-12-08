<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi data tampilan Gantt Chart yang akan diekspor ke Excel.
 *
 * Selama data Rencana Overhaul masih tersimpan di browser, isi jadwal dikirim
 * dari halaman. Endpoint ini hanya membuat file dan tidak menyimpan apa pun.
 */
class ExportRencanaOverhaulExcelRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses menu sudah dijaga middleware auth → usertype:admin → adminmenu.
        return true;
    }

    public function rules(): array
    {
        $period = ['nullable', 'array'];
        $date = ['nullable', 'date_format:Y-m-d'];
        $days = ['nullable', 'numeric', 'min:0', 'max:3660'];
        $text = ['nullable', 'string', 'max:160'];

        return [
            'kind' => ['required', Rule::in(['overhaul', 'barang', 'jasa', 'kalender'])],
            'year' => ['required', 'integer', 'between:1900,2199'],
            'revision' => ['required', 'integer', 'between:0,99'],
            'scale' => ['nullable', Rule::in(['week', 'month', 'year'])],
            'range_label' => ['nullable', 'string', 'max:120'],

            'slots' => ['exclude_if:kind,kalender', 'required', 'array', 'min:1', 'max:400'],
            'slots.*.begin' => ['exclude_if:kind,kalender', 'required', 'date_format:Y-m-d'],
            'slots.*.end' => ['exclude_if:kind,kalender', 'required', 'date_format:Y-m-d'],
            'slots.*.label' => ['exclude_if:kind,kalender', 'nullable', 'string', 'max:10'],

            'years' => ['exclude_unless:kind,kalender', 'required', 'array', 'min:1', 'max:20'],
            'years.*' => ['exclude_unless:kind,kalender', 'integer', 'between:1900,2199'],

            'rows' => ['present', 'array', 'max:500'],
            'rows.*' => ['array'],
            'rows.*.plant' => $text,
            'rows.*.area' => $text,
            'rows.*.name' => $text,
            'rows.*.pic' => $text,
            'rows.*.plan' => $period,
            'rows.*.plan.start' => $date,
            'rows.*.plan.end' => $date,
            'rows.*.plan.days' => $days,
            'rows.*.actual' => $period,
            'rows.*.actual.start' => $date,
            'rows.*.actual.end' => $date,
            'rows.*.actual.days' => $days,
            'rows.*.values' => ['nullable', 'array', 'max:20'],
            'rows.*.values.*.plan' => $period,
            'rows.*.values.*.plan.start' => $date,
            'rows.*.values.*.plan.end' => $date,
            'rows.*.values.*.plan.days' => $days,
            'rows.*.values.*.actual' => $period,
            'rows.*.values.*.actual.start' => $date,
            'rows.*.values.*.actual.end' => $date,
            'rows.*.values.*.actual.days' => $days,
        ];
    }

    public function messages(): array
    {
        return [
            'kind.in' => 'Jenis jadwal tidak dikenal.',
            'rows.max' => 'Data terlalu banyak untuk diekspor sekaligus (maksimal 500 baris).',
            'slots.max' => 'Rentang timeline terlalu panjang untuk diekspor.',
            '*.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ];
    }
}
