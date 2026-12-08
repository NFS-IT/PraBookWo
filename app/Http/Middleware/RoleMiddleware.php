<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi route berdasarkan peran pengguna.
 *
 * Dipakai di route sebagai ->middleware('role:admin') atau
 * ->middleware('role:admin,operator') untuk halaman yang boleh dilihat
 * keduanya. Alias 'role' didaftarkan di bootstrap/app.php.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        if (! $user || ! $user->punyaPeran(...$peran)) {
            abort(403, 'Anda tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
