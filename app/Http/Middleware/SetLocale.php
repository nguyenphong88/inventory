<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->hasSession()
            ? $request->session()->get('ui_locale', config('app.locale', 'en'))
            : config('app.locale', 'en');

        if (! in_array($locale, ['en', 'vi'], true)) {
            $locale = 'en';
        }

        app()->setLocale($locale);
        config(['app.locale' => $locale, 'inventory.app_locale' => $locale]);

        return $next($request);
    }
}
