<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    /**
     * Rute yang tetap boleh diakses walau user masih wajib ganti password
     * (halaman ganti password itu sendiri, dan logout).
     *
     * @var array<int, string>
     */
    protected array $except = [
        'password.force',
        'password.force.update',
        'logout',
    ];

    /**
     * Handle an incoming request.
     *
     * Kalau user yang login masih punya flag `harus_ganti_password` (akun
     * baru dibuat/password direset oleh superadmin), paksa dia ke halaman
     * ganti password dulu sebelum bisa mengakses menu lain mana pun.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->harus_ganti_password && !$request->routeIs(...$this->except)) {
            return redirect()->route('password.force');
        }

        return $next($request);
    }
}
