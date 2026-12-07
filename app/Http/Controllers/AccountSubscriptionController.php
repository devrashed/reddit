<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\StoreSubscriptionRequest;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountSubscriptionController extends Controller
{
    public function store(StoreSubscriptionRequest $request, SubscriptionService $service): RedirectResponse
    {
        $package = SubscriptionPackage::query()->findOrFail($request->validated('package_id'));

        $service->request($request->user(), $package);

        return back()->with(
            'success',
            'Your subscription request has been submitted. An administrator will review it shortly.'
        );
    }

    public function cancel(
        Request $request,
        Subscription $subscription,
        SubscriptionService $service
    ): RedirectResponse {
        abort_unless((int) $subscription->user_id === (int) $request->user()->id, 404);

        if (! $subscription->status->isPending()) {
            return back()->with('warning', 'Only pending subscription requests can be cancelled.');
        }

        $service->cancel($subscription, 'Cancelled by user.');

        return back()->with('success', 'Your subscription request has been cancelled.');
    }
}
