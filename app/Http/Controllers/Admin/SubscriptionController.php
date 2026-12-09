<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivateSubscriptionRequest;
use App\Http\Requests\Admin\ManageSubscriptionRequest;
use App\Http\Requests\Admin\SubscriptionNoteRequest;
use App\Models\Subscription;
use App\Services\Subscriptions\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request, SubscriptionService $service): View
    {
        if ($request->user()?->can('subscriptions.expire')) {
            $service->expireOverdue();
        }

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_column(SubscriptionStatus::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));

        $subscriptions = Subscription::query()
            ->with([
                'user:id,name,email',
                'package:id,name,slug,billing_type,duration_days,price',
                'activatedBy:id,name',
            ])
            ->withStatus($filters['status'] ?? null)
            ->searchUser($search)
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'pendingCount' => Subscription::query()->pending()->count(),
            'statuses' => SubscriptionStatus::cases(),
            'filters' => [
                'status' => $filters['status'] ?? '',
                'search' => $search,
            ],
        ]);
    }

    public function show(Request $request, Subscription $subscription, SubscriptionService $service): View
    {
        if ($request->user()?->can('subscriptions.expire') && $subscription->user) {
            $service->expireOverdueForUser($subscription->user);
        }

        $subscription->refresh();
        $subscription->load(['user', 'package', 'activatedBy']);

        return view('admin.subscriptions.show', [
            'subscription' => $subscription,
            'canRenew' => ! $subscription->package->isLifetime()
                && in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::Expired], true),
        ]);
    }

    public function activate(
        ActivateSubscriptionRequest $request,
        Subscription $subscription,
        SubscriptionService $service
    ): RedirectResponse {
        $activationDate = $request->validated('activation_date');
        $startsAt = $activationDate
            ? CarbonImmutable::parse($activationDate, config('app.timezone'))
            : null;

        $service->activate($subscription, $request->user(), $request->validated('admin_note'), $startsAt);

        return redirect()
            ->route('admin.subscriptions.show', $subscription)
            ->with('success', 'Subscription activated successfully.');
    }

    public function reject(
        SubscriptionNoteRequest $request,
        Subscription $subscription,
        SubscriptionService $service
    ): RedirectResponse {
        $service->reject($subscription, $request->validated('admin_note'));

        return redirect()
            ->route('admin.subscriptions.show', $subscription)
            ->with('success', 'Subscription request rejected.');
    }

    public function cancel(
        SubscriptionNoteRequest $request,
        Subscription $subscription,
        SubscriptionService $service
    ): RedirectResponse {
        $service->cancel($subscription, $request->validated('admin_note'));

        return redirect()
            ->route('admin.subscriptions.show', $subscription)
            ->with('success', 'Subscription cancelled.');
    }

    public function renew(
        ManageSubscriptionRequest $request,
        Subscription $subscription,
        SubscriptionService $service
    ): RedirectResponse {
        $service->renew($subscription, $request->user(), $request->validated('admin_note'));

        return redirect()
            ->route('admin.subscriptions.show', $subscription)
            ->with('success', 'Subscription renewed successfully.');
    }

    public function expire(Request $request, SubscriptionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('subscriptions.expire'), 403);

        $count = $service->expireOverdue();

        return back()->with('success', "{$count} overdue subscription(s) marked as expired.");
    }
}
