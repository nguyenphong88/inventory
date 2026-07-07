<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectEmployeeDeletes
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('DELETE') && $request->user() && ! $request->user()->isAdmin()) {
            abort(403, __('ui.errors.employee_delete_forbidden'));
        }

        return $next($request);
    }
}
