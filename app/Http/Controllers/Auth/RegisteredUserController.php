<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $verificationRequired = (bool) config('auth.email_verification');

        $user = new User;
        $user->forceFill([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'usertype' => 'User',
        ])->save();

        if (! $verificationRequired) {
            $user->markEmailAsVerified();
        }

        event(new Registered($user));

        if ($verificationRequired) {
            return redirect()
                ->route('register', ['tab' => 'login'])
                ->withInput(['email' => $user->email])
                ->with('success', __('Your account has been created. Check your email and click the verification link before signing in.'));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('account.show')
            ->with('success', __('Your account has been created.'));
    }
}
