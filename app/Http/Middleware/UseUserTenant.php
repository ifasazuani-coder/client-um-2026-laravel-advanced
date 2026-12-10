<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UseUserTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        ($request->user() ?? $request->user('sanctum'))?->tenant?->makeCurrent();

        return $next($request);
    }
}
