<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\RequestEmailChangeRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Services\Account\EmailChangeService;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountProfileController extends Controller
{
    public function edit(Request $request, SubscriptionAccessService $access): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdministrator()) {
            return redirect()->route('admin.dashboard');
        }

        return view('account.profile', [
            'user' => $user,
            'access' => $access->for($user),
        ]);
    }

    public function updateName(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->forceFill(['name' => $request->validated('name')])->save();

        return redirect()->route('account.profile.edit')->with('success', 'Your name has been updated.');
    }

    public function requestEmail(RequestEmailChangeRequest $request, EmailChangeService $service): RedirectResponse
    {
        $sent = $service->request($request->user(), $request->validated('new_email'));

        return $this->afterSend($sent, 'Email change requested. We sent a verification link to the new address.');
    }

    public function resendEmail(Request $request, EmailChangeService $service): RedirectResponse
    {
        abort_if($request->user()->isAdministrator(), 403);

        if ($request->user()->pending_email === null) {
            return redirect()->route('account.profile.edit')->with('warning', 'There is no pending email change.');
        }

        return $this->afterSend($service->resend($request->user()), 'A new verification link has been sent. Earlier links no longer work.');
    }

    public function confirmEmail(Request $request, string $token, EmailChangeService $service): RedirectResponse
    {
        abort_if($request->user()->isAdministrator(), 403);

        $redirect = redirect()->route('account.profile.edit');

        return match ($service->confirm($request->user(), $token)) {
            EmailChangeService::CONFIRMED => $redirect->with('success', 'Your email address has been changed.'),
            EmailChangeService::EXPIRED => $redirect->with('danger', 'This verification link has expired. Request a new one below.'),
            EmailChangeService::TAKEN => $redirect->with('danger', 'That email address is no longer available. Choose a different one.'),
            default => $redirect->with('danger', 'This verification link is invalid or has already been used.'),
        };
    }

    private function afterSend(bool $sent, string $message): RedirectResponse
    {
        $redirect = redirect()->route('account.profile.edit');

        return $sent
            ? $redirect->with('success', $message)
            : $redirect->with('warning', 'We could not send the verification email. Use "Resend verification email" to try again.');
    }
}
