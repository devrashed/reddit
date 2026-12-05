<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPackage;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountStatusController extends Controller
{
    public function __invoke(Request $request, SubscriptionAccessService $access): View
    {
        $user = $request->user();

        return view('account.status', [
            'user' => $user,
            'access' => $access->for($user),
            'packages' => SubscriptionPackage::query()->active()->get(),
            'subscriptionHistory' => $user->subscriptions()->with('package')->latest('id')->limit(10)->get(),
            'contactEmail' => config('admin.email', 'admin@example.com'),
        ]);
    }
}
