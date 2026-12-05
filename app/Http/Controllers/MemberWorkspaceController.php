<?php

namespace App\Http\Controllers;

use App\Services\Subscriptions\SubscriptionAccess;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberWorkspaceController extends Controller
{
    public function __invoke(
        Request $request,
        SubscriptionAccessService $accessService
    ): View {
        $access = $request->attributes->get('subscriptionAccess');

        if (! $access instanceof SubscriptionAccess) {
            $access = $accessService->for($request->user());
        }

        return view('member.workspace', [
            'user' => $request->user(),
            'access' => $access,
            'subscription' => $access->current,
        ]);
    }
}
