<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberBillingController extends Controller
{
    public function __invoke(
        Request $request,
        SubscriptionAccessService $access
    ): View|RedirectResponse {
        if ($request->user()->isAdministrator()) {
            return redirect()->route('admin.dashboard');
        }

        $user = $request->user();
        $snapshot = $access->for($user);

        return view('member.billing', [
            'user' => $user,
            'access' => $snapshot,
            'history' => $user->subscriptions()->with('package')->latest('id')->limit(10)->get(),
            'contactEmail' => config('admin.email', 'admin@example.com'),
            'checkoutPanel' => $this->checkoutPanel($user, $snapshot->current !== null || $snapshot->upcoming !== null || $snapshot->pending !== null),
        ]);
    }

    /**
     * Describe the user's own latest Paddle checkout, only while no subscription exists yet.
     *
     * @return array{state: string, package: ?SubscriptionPackage}|null
     */
    private function checkoutPanel(User $user, bool $hasSubscription): ?array
    {
        if ($hasSubscription) {
            return null;
        }

        $checkout = SubscriptionCheckout::query()
            ->where('user_id', $user->getKey())
            ->where('provider', 'paddle')
            ->with('package')
            ->latest('id')
            ->first();

        if ($checkout === null || $checkout->status === 'completed') {
            return null;
        }

        $live = in_array($checkout->status, ['processing', 'created'], true)
            && $checkout->expires_at?->isFuture();

        $state = match (true) {
            $checkout->status === 'paid' => $user->hasVerifiedEmail() ? 'finalising' : 'verify',
            $checkout->status === 'needs_review' => 'review',
            $live => 'pending',
            default => 'retry',
        };

        $package = $checkout->package?->is_active ? $checkout->package : null;

        return ['state' => $state, 'package' => $package];
    }
}
