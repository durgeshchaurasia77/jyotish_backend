<?php

namespace App\Http\Middleware;

use Closure;

class AddXContentTypeOptions
{
    public function handle($request, Closure $next)
    {
        // Add the header
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        
        return $response;
    }
}

