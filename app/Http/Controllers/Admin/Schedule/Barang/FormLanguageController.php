<?php

namespace App\Http\Controllers\Admin\Schedule\Barang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Schedule\Barang\UpdateFormLanguageRequest;
use App\Support\Schedule\Barang\AjuanForm;
use Illuminate\Http\Response;

class FormLanguageController extends Controller
{
    public function __invoke(UpdateFormLanguageRequest $request): Response
    {
        $request->session()->put(AjuanForm::LOCALE_SESSION_KEY, $request->validated('locale'));

        return response()->noContent();
    }
}
