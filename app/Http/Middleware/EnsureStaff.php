<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate of the admin panel ("admin" alias).
 * Guests are sent to the admin login; customers always get 403.
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }

        abort_unless($user->is_active && $user->isStaffMember(), 403, 'You are not allowed to access the admin area.');

        return $next($request);
    }
}
