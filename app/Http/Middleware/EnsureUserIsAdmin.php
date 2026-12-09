<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->isAdministrator() || ! $user->is_active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Administrator access is required.'], 403);
            }

            abort(403, 'Administrator access is required.');
        }

        return $next($request);
    }
}
