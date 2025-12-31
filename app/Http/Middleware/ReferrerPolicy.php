<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReferrerPolicy
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        // Add Referrer-Policy header to the response
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Content-Security-Policy',
        "default-src 'self';
         font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com https://cdn.linearicons.com https://cdn.jsdelivr.net;"
    );

        return $response;
    }

}
