<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class LogApiHits
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
     {
    $route = $request->route();
    $uri = $route ? $route->uri() : 'unknown';

    $logFilePath = storage_path('logs/api_hits.log');

    if (!file_exists($logFilePath)) {
        file_put_contents($logFilePath, json_encode([]));
    }

    $hits = json_decode(file_get_contents($logFilePath), true);

    $hits[$uri] = ($hits[$uri] ?? 0) + 1;

    // Sort hits descending by count
    arsort($hits);

    file_put_contents($logFilePath, json_encode($hits, JSON_PRETTY_PRINT), LOCK_EX);

    return $next($request);
}

}
