<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ContentSecurityPolicy
{
public function handle(Request $request, Closure $next)
{
    // Define the CSP policy in a single line (no newlines) with updated connect-src for maps.googleapis.com
    $csp = "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://fonts.gstatic.com https://cdn.datatables.net https://code.jquery.com https://ajax.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://maps.googleapis.com https://www.latogo.de http://keith-wood.name https://unpkg.com https://stackpath.bootstrapcdn.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://cdn.datatables.net https://cdn.linearicons.com https://ajax.googleapis.com http://keith-wood.name; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net data:; img-src 'self' data: https://cdn.datatables.net https://cdnjs.cloudflare.com blob:; connect-src 'self' wss://129-227-101-6.edge.agora.io:4704 wss://129-227-101-6.edge.agora.io:4717 wss://129-227-101-6.edge.agora.io:4716 wss://129-227-101-6.edge.agora.io wss://129-227-101-6.edge.sd-rtn.com:4704 wss://129-227-101-6.edge.sd-rtn.com:4716 wss://129-227-101-6.edge.sd-rtn.com:4717 wss://129-227-101-6.edge.sd-rtn.com https://cds-ap-web-1.agora.io https://cds-web-2.ap.sd-rtn.com https://cds-ap-web-3.agora.io https://webrtc2-2.ap.sd-rtn.com https://webrtc2-ap-web-1.agora.io https://statscollector-1.agora.io https://maps.googleapis.com; frame-src 'none'; object-src 'none';";
    // Add the CSP header to the response
    $response = $next($request);
    $response->headers->set('Content-Security-Policy', $csp);

    return $response;
}



}

