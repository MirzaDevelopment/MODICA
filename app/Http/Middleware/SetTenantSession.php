<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetTenantSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && !session()->has('tenantSlug')) {
            $tenantSlug = Auth::user()->tenant()->first()?->slug;

            if ($tenantSlug) {
                session()->put('tenantSlug', $tenantSlug);
            }
        }

        return $next($request);
    }
}