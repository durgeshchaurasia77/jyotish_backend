<?php

namespace App\Http\Middleware;

use Closure;

class SetXFrameOptions
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        
        // Set the X-Frame-Options header to 'DENY' or 'SAMEORIGIN'
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN'); // or 'DENY'

        return $response;
    }
}

