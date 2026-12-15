<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetInterfaceLocale;
use App\Http\Requests\UpdateInterfaceLanguageRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class InterfaceLanguageController extends Controller
{
    public function __invoke(UpdateInterfaceLanguageRequest $request): Response|RedirectResponse
    {
        $request->session()->put(SetInterfaceLocale::SESSION_KEY, $request->validated('locale'));

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        $previous = url()->previous();

        return str_starts_with($previous, $request->getSchemeAndHttpHost().'/')
            ? redirect()->to($previous)
            : redirect()->route($request->user()->dashboardRouteName());
    }
}
