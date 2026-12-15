<?php

namespace App\Http\Requests;

use App\Http\Middleware\SetInterfaceLocale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInterfaceLanguageRequest extends FormRequest
{
    public function rules(): array
    {
        return ['locale' => ['required', 'string', Rule::in(array_keys(SetInterfaceLocale::LANGUAGES))]];
    }
}
