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
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Vary', trim($response->headers->get('Vary', 'Accept-Encoding') ?: 'Accept-Encoding'));

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($contentType !== '' && ! str_contains(strtolower($contentType), 'charset=')) {
            $charsetTypes = [
                'text/html',
                'text/plain',
                'text/css',
                'application/json',
                'application/javascript',
                'application/xml',
                'image/svg+xml',
            ];

            foreach ($charsetTypes as $charsetType) {
                if (! str_starts_with($contentType, $charsetType)) {
                    continue;
                }

                $response->headers->set('Content-Type', $contentType.'; charset=UTF-8');
                break;
            }
        }

        if ($request->expectsJson() || str_starts_with((string) $request->path(), 'session-conflict/')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        } elseif (! $response->headers->has('Cache-Control')) {
            $response->headers->set('Cache-Control', 'private, no-cache, max-age=0');
        }

        return $response;
    }
}
