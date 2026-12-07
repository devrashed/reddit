<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccountPasswordController extends Controller
{
    public function edit(Request $request, SubscriptionAccessService $access): View
    {
        return view('account.change-password', [
            'user' => $request->user(),
            'access' => $access->for($request->user()),
        ]);
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        // Sign out every other device. Only possible with the database session driver (sessions.user_id);
        // other drivers keep other sessions until they expire. The remember-me token is rotated above.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $request->user()->getKey())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('success', 'Password updated successfully.');
    }
}
