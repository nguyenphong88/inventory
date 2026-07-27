<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->httpsRequired()) {
            return $next($request);
        }

        URL::forceScheme('https');
        if ($request->isSecure()) {
            return $next($request);
        }

        $appUrl = parse_url((string) config('app.url'));
        $canonicalHost = is_array($appUrl) ? ($appUrl['host'] ?? null) : null;
        if (! is_string($canonicalHost) || $canonicalHost === '') {
            abort(500, 'APP_URL must contain a canonical host when HTTPS is required.');
        }
        $canonicalPort = isset($appUrl['port']) && (int) $appUrl['port'] !== 443
            ? ':'.(int) $appUrl['port']
            : '';
        $secureUrl = 'https://'.$canonicalHost.$canonicalPort.$request->getRequestUri();

        return redirect()->away($secureUrl, 308);
    }

    private function httpsRequired(): bool
    {
        return (bool) config('session.secure')
            || str_starts_with((string) config('app.url'), 'https://');
    }
}
