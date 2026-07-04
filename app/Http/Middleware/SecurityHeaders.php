<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        header_remove('X-Powered-By');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($contentType !== '' && ! str_contains(strtolower($contentType), 'charset=')) {
            if (str_starts_with($contentType, 'text/html') || str_starts_with($contentType, 'application/json')) {
                $response->headers->set('Content-Type', $contentType.'; charset=UTF-8');
            }
        }

        if ($request->expectsJson() || str_starts_with((string) $request->path(), 'session-conflict/')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
