<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use illuminate\Support\Facades\Auth;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // if(Auth::check()){
        //     /** @var App\Models\User */
        //         $user= Auth::user();
        //         // dd($user->hasRole(['Super Admin','Sub Admin']));
        //         if($user->hasRole(['Super Admin','Sub Admin'])){
        //             return $next($request);
        //         }
        //         abort(403, 'User does not have correct Role');

        // }
        if(Auth::check() && Auth::user()->user_type == '0')
        {
            return $next($request);
        }
        if(Auth::check() && Auth::user()->user_type == '3')
        {
            return $next($request);
        }
        return redirect()->route('admin.login');
    }
}
