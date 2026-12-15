<?php

namespace App\Http\Requests\Admin\Schedule\Barang;

use App\Support\Schedule\Barang\AjuanForm;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFormLanguageRequest extends FormRequest
{
    public function rules(): array
    {
        return ['locale' => ['required', 'string', Rule::in(AjuanForm::LOCALES)]];
    }
}
