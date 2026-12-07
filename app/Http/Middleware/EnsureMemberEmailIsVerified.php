<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks unverified members from member features while AUTH_EMAIL_VERIFICATION is on.
 * Read at request time (not at route registration). Administrators keep their own route-level gate.
 */
class EnsureMemberEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('auth.email_verification')
            || $user === null
            || $user->isAdministrator()
            || $user->hasVerifiedEmail()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Your email address is not verified.');
        }

        return redirect()
            ->route('verification.notice')
            ->with('warning', __('Please verify your email address to use this feature.'));
    }
}
