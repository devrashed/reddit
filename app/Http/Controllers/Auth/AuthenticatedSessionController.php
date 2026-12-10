<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate an administrator and start an authenticated session.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        return $this->attemptLogin($request, allowMembers: false);
    }

    /**
     * Authenticate a member from the public Login tab.
     */
    public function storeMember(LoginRequest $request): RedirectResponse
    {
        return $this->attemptLogin($request, allowMembers: true);
    }

    private function attemptLogin(LoginRequest $request, bool $allowMembers): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        $isAdmin = $user->isAdministrator();

        if (! $allowMembers && ! $isAdmin) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('register', ['tab' => 'login'])
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => __('Administrator login only. Members should use the member login tab.'),
                ]);
        }

        if ($allowMembers && $isAdmin) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => __('Administrator accounts must use the admin login page.'),
                ]);
        }

        if (config('auth.email_verification') && ! $user->hasVerifiedEmail()) {
            if (! $isAdmin) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('register', ['tab' => 'login'])
                    ->withInput($request->only('email'))
                    ->withErrors([
                        'email' => __('Please verify your email address before signing in. Check your inbox for the verification link.'),
                    ]);
            }

            return redirect()->route('verification.notice');
        }

        if ($isAdmin) {
            return redirect()
                ->intended(route('admin.dashboard'))
                ->with('success', __('Welcome back, :name.', ['name' => $user->name]));
        }

        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && $this->isUserIntendedUrl($intended)) {
            return redirect()->to($intended)->with('success', __('Welcome back, :name.', ['name' => $user->name]));
        }

        return redirect()
            ->route('dashboard')
            ->with('success', __('Welcome back, :name.', ['name' => $user->name]));
    }

    private function isUserIntendedUrl(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '';

        return ! str_starts_with($path, '/admin');
    }

    /**
     * End the authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $isAdmin = (bool) $request->user()?->isAdministrator();

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $destination = $isAdmin
            ? route('login')
            : route('register', ['tab' => 'login']);

        return redirect()
            ->to($destination)
            ->with('success', __('You have been signed out.'));
    }
}
