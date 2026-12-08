<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class EmailVerificationNotificationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->to($this->destination($user));
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            // Never log the message: it can contain the address or the signed link.
            Log::warning('Verification email could not be sent.', [
                'user_id' => $user->getKey(),
                'exception' => $exception::class,
            ]);

            return back()->with('warning', __('We could not send the verification email. Please try again in a few minutes.'));
        }

        return back()->with('success', __('A new verification link has been sent to your email address.'));
    }

    private function destination(User $user): string
    {
        return $user->isAdministrator() ? route('admin.dashboard') : route('dashboard');
    }
}
