<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/*
 * Route middleware `permission:{key}`. Aborts 403 with the legacy denial message
 * unless the authenticated user resolves the given permission key. Superadmin
 * (SYSTEM / ADMINISTRATOR) bypasses via User::hasPermission().
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();

        abort_unless($user && $user->hasPermission($ability), 403, 'User not allowed!');

        return $next($request);
    }
}
