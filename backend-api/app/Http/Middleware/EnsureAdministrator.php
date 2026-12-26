<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role?->slug !== 'admin') {
            return api_error('Administrator access is required.', 403);
        }

        return $next($request);
    }
}
