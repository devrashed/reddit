<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPackage;
use App\Services\Payments\Paddle\PaddleCheckoutAvailability;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(
        Request $request,
        SubscriptionAccessService $access,
        PaddleCheckoutAvailability $paddleAvailability
    ): View {
        $packages = SubscriptionPackage::query()->active()->get();
        $user = $request->user();
        $accountAccess = $user !== null ? $access->for($user) : null;
        $paddle = $paddleAvailability->resolve($packages);

        return view('public.home', [
            'packages' => $packages,
            'accountAccess' => $accountAccess,
            'paddleCheckoutEnabled' => $paddle['enabled'],
            'paddleClientToken' => $paddle['client_token'],
            'paddleEnvironment' => $paddle['environment'],
        ]);
    }
}
