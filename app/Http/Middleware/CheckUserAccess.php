<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckUserAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $menu
     * @param  string|null  $operation
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $menu, $operation = null)
    {
        // Check if the user is authenticated
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // Check if user has access to the requested menu and operation
        if (!$user->hasAccess($menu, $operation)) {
            // Redirect with error message or abort with 403 Forbidden
            return redirect()->route('home')->with('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        }

        return $next($request);
    }
}