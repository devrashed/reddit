<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\StoreDeletionRequest;
use App\Models\AccountDeletionRequest;
use App\Services\Account\AccountDeletionService;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountDeletionController extends Controller
{
    public function show(Request $request, SubscriptionAccessService $access): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdministrator()) {
            return redirect()->route('admin.dashboard');
        }

        $requests = AccountDeletionRequest::query()->where('user_id', $user->getKey())->latest('id')->limit(10)->get();

        return view('account.deletion', [
            'user' => $user,
            'access' => $access->for($user),
            'requests' => $requests,
            'openRequest' => $requests->first(fn (AccountDeletionRequest $r) => $r->status->isOpen()),
        ]);
    }

    public function store(StoreDeletionRequest $request, AccountDeletionService $service): RedirectResponse
    {
        $service->submit($request->user());

        return redirect()->route('account.deletion.show')
            ->with('success', 'Deletion request submitted. Your account has not been deleted; an administrator will review it.');
    }

    public function cancel(Request $request, AccountDeletionRequest $deletionRequest, AccountDeletionService $service): RedirectResponse
    {
        abort_if($request->user()->isAdministrator(), 403);
        // Someone else's request looks like a missing one.
        abort_unless($deletionRequest->user_id === $request->user()->getKey(), 404);

        $service->cancel($deletionRequest, $request->user());

        return redirect()->route('account.deletion.show')->with('success', 'Your deletion request was cancelled.');
    }
}
