<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = config('app.locale', 'en');

        try {
            if (Schema::hasTable('settings')) {
                $locale = DB::table('settings')->where('key', 'app_locale')->value('value') ?: $locale;
            }
        } catch (Throwable) {
            $locale = config('app.locale', 'en');
        }

        if (! in_array($locale, ['en', 'vi'], true)) {
            $locale = 'en';
        }

        app()->setLocale($locale);
        config(['app.locale' => $locale, 'inventory.app_locale' => $locale]);

        return $next($request);
    }
}
