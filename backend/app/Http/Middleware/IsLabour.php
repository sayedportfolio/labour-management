<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Exceptions\AuthorizationException;

class IsLabour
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
        if (!auth()->check()) {
            throw new AuthorizationException('Authentication required');
        }

        $user = auth()->user();
        if (!$user->hasRole('labour')) {
            throw new AuthorizationException('Access denied. Labour role required.');
        }

        return $next($request);
    }
}
