<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class EmailVerificationNotificationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            $validated = $request->validate([
                'email' => ['required', 'string', 'email'],
            ]);

            $user = User::query()
                ->where('email', Str::lower(trim($validated['email'])))
                ->first();

            if ($user === null || $user->hasVerifiedEmail()) {
                return back()->with('success', $this->sentMessage());
            }
        } elseif ($user->hasVerifiedEmail()) {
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

            if ($request->user() !== null) {
                return back()->with('warning', __('We could not send the verification email. Please try again in a few minutes.'));
            }

            return back()->with('success', $this->sentMessage());
        }

        return back()->with('success', $request->user() !== null
            ? __('A new verification link has been sent to your email address.')
            : $this->sentMessage());
    }

    private function sentMessage(): string
    {
        return __('If an unverified account exists for that email address, a verification link has been sent.');
    }

    private function destination(User $user): string
    {
        return $user->isAdministrator() ? route('admin.dashboard') : route('dashboard');
    }
}
