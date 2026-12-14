<?php

use App\Http\Middleware\EnsureActiveSubscription;
use App\Http\Middleware\EnsureMemberEmailIsVerified;
use App\Http\Middleware\EnsureRedditImportPayloadSizeIsAllowed;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::group([], base_path('routes/webhooks.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            EnsureUserIsActive::class,
        ]);

        $middleware->prepend(EnsureRedditImportPayloadSizeIsAllowed::class);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'member.verified' => EnsureMemberEmailIsVerified::class,
            'permission' => EnsureUserHasPermission::class,
            'subscription.active' => EnsureActiveSubscription::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['json']);

        $exceptions->render(function (HttpException $exception, Request $request) {
            if (
                $exception->getStatusCode() !== 419
                || ! $request->isMethod('post')
                || ! $request->is('logout')
            ) {
                return null;
            }

            $isAdmin = (bool) Auth::guard('web')->user()?->isAdministrator();

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $destination = $isAdmin
                ? route('login')
                : route('register', ['tab' => 'login']);

            return redirect()
                ->to($destination)
                ->with('success', __('You have been signed out.'));
        });
    })->create();
