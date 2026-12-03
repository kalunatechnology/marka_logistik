<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class LogView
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
        $roles = auth()->user()->roles;
        if ($roles->contains('name', 'system')) {
            return $next($request);
        }
        return abort(404);
    }
}
