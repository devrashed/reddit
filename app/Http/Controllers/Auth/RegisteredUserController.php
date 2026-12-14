<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $plan = $request->query('plan');
        $package = null;

        if ($plan !== null && $plan !== '') {
            $package = is_string($plan)
                ? SubscriptionPackage::query()->active()->where('slug', $plan)->first()
                : null;

            if ($package === null) {
                return redirect()
                    ->to(route('home').'#pricing')
                    ->with('warning', __('That package is not available. Please choose one of the packages below.'));
            }
        }

        return view('auth.register', ['package' => $package]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = new User;
        $user->forceFill([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'usertype' => 'User',
            'is_active' => true,
        ])->save();

        // The email stays unverified: only the verification link may verify it.
        $mailSent = true;

        try {
            event(new Registered($user));
        } catch (Throwable $exception) {
            // Never log the message: it can contain the address or the signed link.
            Log::warning('Verification email could not be sent after registration.', [
                'user_id' => $user->getKey(),
                'exception' => $exception::class,
            ]);
            $mailSent = false;
        }

        Auth::login($user);
        $request->session()->regenerate();

        $message = $mailSent
            ? __('Your account has been created. We sent a verification link to your email address.')
            : __('Your account has been created. We could not send the verification email; you can resend it from the Billing page.');

        $plan = $request->validated('plan');

        return redirect()
            ->to($plan !== null
                ? route('checkout.continue', ['plan' => $plan])
                : route('billing'))
            ->with('success', $message);
    }
}
