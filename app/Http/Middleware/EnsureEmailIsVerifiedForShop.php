<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "verified.shop": blocks unverified customers only when
 * SHOP_REQUIRE_VERIFIED_EMAIL=true (recommended in production).
 */
class EnsureEmailIsVerifiedForShop
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('shop.require_verified_email') && $request->user() && ! $request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'Please verify your e-mail address before placing an order.');
        }

        return $next($request);
    }
}
