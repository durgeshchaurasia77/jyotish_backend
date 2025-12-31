<?php
 
namespace App\Http\Middleware;
 
use Closure;
use App\Models\Log;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
 
class LogActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
 
        Log::create([
            'request_url' => $request->fullUrl(),
            'user_ip_address' => $request->ip(),
            'auth_id' => $request->user() ? $request->user()->id : null,
            'user_agent' => $request->userAgent(),
            'controller_name' => class_basename($request->route()->getController()),
            'method_name' => $request->route()->getActionMethod(),
            'request_method' => $request->method(),
            'payload' => json_encode($request->all()),
        ]);
 
        return $next($request);
    }
}