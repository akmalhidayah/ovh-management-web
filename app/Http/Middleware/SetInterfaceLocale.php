<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetInterfaceLocale
{
    public const SESSION_KEY = 'interface_locale';

    public const LANGUAGES = ['id' => 'Indonesia', 'en' => 'English'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get(self::SESSION_KEY, $request->session()->get('schedule.barang.form_locale'));
        app()->setLocale(is_string($locale) && isset(self::LANGUAGES[$locale]) ? $locale : 'id');

        return $next($request);
    }
}
