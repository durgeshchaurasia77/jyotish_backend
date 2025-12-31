<?php

namespace App\Http\Middleware;

use Closure;

class SetPermissionsPolicy
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        // Set Permissions-Policy header
        $response->headers->set('Permissions-Policy', 'geolocation=(self), microphone=(), camera=()');

        return $response;
    }
}

