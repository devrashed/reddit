<?php

namespace App\Http\Controllers;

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

        return view('member.billing', [
            'user' => $user,
            'access' => $access->for($user),
            'history' => $user->subscriptions()->with('package')->latest('id')->limit(10)->get(),
            'contactEmail' => config('admin.email', 'admin@example.com'),
        ]);
    }
}
