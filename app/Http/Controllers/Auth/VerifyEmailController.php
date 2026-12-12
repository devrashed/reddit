<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = User::query()->findOrFail($request->route('id'));

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $request->route('hash'))) {
            abort(403);
        }

        $authenticatedUser = $request->user();

        if ($authenticatedUser !== null && ! $authenticatedUser->is($user)) {
            abort(403);
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        if ($authenticatedUser !== null) {
            return redirect()
                ->to($this->destination($user))
                ->with('success', __('Your email address has been verified.'));
        }

        return redirect()
            ->route($user->isAdministrator() ? 'login' : 'register', $user->isAdministrator() ? [] : ['tab' => 'login'])
            ->withInput(['email' => $user->email])
            ->with('success', __('Your email address has been verified. Please sign in.'));
    }

    private function destination(User $user): string
    {
        return $user->isAdministrator() ? route('admin.dashboard') : route('dashboard');
    }
}
