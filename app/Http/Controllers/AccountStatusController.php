<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPackage;
use App\Services\Payments\Paddle\PaddleCheckoutAvailability;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountStatusController extends Controller
{
    public function __invoke(
        Request $request,
        SubscriptionAccessService $access,
        PaddleCheckoutAvailability $paddleAvailability
    ): View {
        $user = $request->user();
        $packages = SubscriptionPackage::query()->active()->get();
        $paddle = $paddleAvailability->resolve($packages);

        return view('account.status', [
            'user' => $user,
            'access' => $access->for($user),
            'packages' => $packages,
            'subscriptionHistory' => $user->subscriptions()->with('package')->latest('id')->limit(10)->get(),
            'contactEmail' => config('admin.email', 'admin@example.com'),
            'paddleCheckoutEnabled' => $paddle['enabled'],
            'paddleClientToken' => $paddle['client_token'],
            'paddleEnvironment' => $paddle['environment'],
        ]);
    }
}
