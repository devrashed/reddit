<?php

namespace App\Http\Middleware;

use App\Services\Subscriptions\SubscriptionAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function __construct(private SubscriptionAccessService $access) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $access = $this->access->for($user);

        if (! $access->hasAccess) {
            if ($request->expectsJson()) {
                abort(403, 'An active subscription is required.');
            }

            if (! $access->emailVerified) {
                return redirect()
                    ->route('billing')
                    ->with('warning', 'Verify your email address to unlock paid features.');
            }

            return redirect()
                ->route('account.show')
                ->with('warning', 'An active subscription is required to access the member workspace.');
        }

        $request->attributes->set('subscriptionAccess', $access);

        return $next($request);
    }
}
