<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless(
            $user && (in_array($user->role, $roles, true) || ($user->isSuperAdmin() && in_array('admin', $roles, true))),
            403,
            __('ui.errors.forbidden')
        );

        return $next($request);
    }
}
