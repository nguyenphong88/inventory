<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $module, string $action = 'view'): Response
    {
        $user = $request->user();
        $legacyProductToolAccess = $user
            && $module === 'products'
            && in_array($action, ['opening_stock', 'serial_tools'], true)
            && $user->canDo('products', 'create');
        abort_unless($user && ($user->canDo($module, $action) || $legacyProductToolAccess), 403, __('ui.errors.forbidden'));

        return $next($request);
    }
}
