<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user === null || $user->is_active) {
            return $next($request);
        }

        $message = __('Your account has been deactivated. Please contact the administrator.');
        $isAdmin = $user->isAdministrator();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        $destination = $isAdmin
            ? route('login')
            : route('register', ['tab' => 'login']);

        return redirect()
            ->to($destination)
            ->withErrors(['email' => $message]);
    }
}
