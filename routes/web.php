<?php

use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\AccountStatusController;
use App\Http\Controllers\AccountSubscriptionController;
use App\Http\Controllers\Admin\AiAnalysisController;
use App\Http\Controllers\Admin\BusinessIdeaController;
use App\Http\Controllers\Admin\ChangePasswordController;
use App\Http\Controllers\Admin\CollectionLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PainPointController;
use App\Http\Controllers\Admin\RedditImportController;
use App\Http\Controllers\Admin\RedditPostController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SubredditController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\SystemStatusController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberBillingController;
use App\Http\Controllers\MemberOpportunityController;
use App\Http\Controllers\MemberWorkspaceController;
use App\Http\Controllers\UserDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('/privacy-policy', 'public.privacy')->name('privacy-policy');
Route::view('/terms-and-conditions', 'public.terms')->name('terms-and-conditions');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::post('member/login', [AuthenticatedSessionController::class, 'storeMember'])
        ->name('member.login.store');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.store');
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('verify-email', EmailVerificationPromptController::class)
    ->middleware('auth')
    ->name('verification.notice');

Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['auth', 'signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

Route::get('dashboard', UserDashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

Route::get('dashboard/opportunities/{redditPost}', MemberOpportunityController::class)
    ->middleware(['auth', 'subscription.active'])
    ->name('member.opportunities.show');

Route::get('billing', MemberBillingController::class)
    ->middleware('auth')
    ->name('billing');

Route::get('account', AccountStatusController::class)
    ->middleware('auth')
    ->name('account.show');

Route::get('account/change-password', [AccountPasswordController::class, 'edit'])
    ->middleware('auth')
    ->name('account.password.edit');

Route::put('account/change-password', [AccountPasswordController::class, 'update'])
    ->middleware('auth')
    ->name('account.password.update');

Route::post('account/subscription', [AccountSubscriptionController::class, 'store'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('account.subscription.store');

Route::post('account/subscription/{subscription}/cancel', [AccountSubscriptionController::class, 'cancel'])
    ->middleware('auth')
    ->name('account.subscription.cancel');

Route::get('workspace', MemberWorkspaceController::class)
    ->middleware(['auth', 'subscription.active'])
    ->name('member.workspace');

$adminMiddleware = ['auth', 'admin'];

if (config('auth.email_verification')) {
    $adminMiddleware[] = 'verified';
}

Route::middleware($adminMiddleware)
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('reddit-posts', [RedditPostController::class, 'index'])->name('reddit-posts.index');
        Route::get('reddit-posts/{redditPost}', [RedditPostController::class, 'show'])->name('reddit-posts.show');
        Route::get('reddit-posts/{redditPost}/analysis', [RedditPostController::class, 'analysis'])->name('reddit-posts.analysis');
        Route::post('reddit-posts/{redditPost}/analyze', [RedditPostController::class, 'analyze'])->name('reddit-posts.analyze');
        Route::post('reddit-posts/{redditPost}/reanalyze', [RedditPostController::class, 'reanalyze'])->name('reddit-posts.reanalyze');

        Route::delete('reddit-posts/bulk', [RedditPostController::class, 'bulkDestroy'])->name('reddit-posts.bulk-destroy');
        Route::delete('reddit-posts/{redditPost}', [RedditPostController::class, 'destroy'])->name('reddit-posts.destroy');

        Route::get('pain-points', [PainPointController::class, 'index'])->name('pain-points.index');
        Route::get('pain-points/{painPoint}', [PainPointController::class, 'show'])->name('pain-points.show');
        Route::get('business-ideas', [BusinessIdeaController::class, 'index'])->name('business-ideas.index');
        Route::get('business-ideas/{businessIdea}', [BusinessIdeaController::class, 'show'])->name('business-ideas.show');

        Route::get('subreddits', [SubredditController::class, 'index'])->name('subreddits.index');
        Route::get('subreddits/create', [SubredditController::class, 'create'])->name('subreddits.create');
        Route::post('subreddits', [SubredditController::class, 'store'])->name('subreddits.store');
        Route::get('subreddits/{subreddit}', [SubredditController::class, 'show'])->name('subreddits.show');
        Route::get('subreddits/{subreddit}/edit', [SubredditController::class, 'edit'])->name('subreddits.edit');
        Route::put('subreddits/{subreddit}', [SubredditController::class, 'update'])->name('subreddits.update');
        Route::patch('subreddits/{subreddit}/status', [SubredditController::class, 'updateStatus'])->name('subreddits.status');
        Route::delete('subreddits/{subreddit}', [SubredditController::class, 'destroy'])->name('subreddits.destroy');

        Route::get('reddit-import', [RedditImportController::class, 'index'])->name('reddit-import.index');
        Route::post('reddit-import', [RedditImportController::class, 'store'])->name('reddit-import.store');

        Route::get('ai-analysis', [AiAnalysisController::class, 'index'])->name('ai-analysis.index');
        Route::get('collection-logs', [CollectionLogController::class, 'index'])->name('collection-logs.index');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');

        Route::get('subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('subscriptions/expire-overdue', [SubscriptionController::class, 'expire'])->name('subscriptions.expire');
        Route::get('subscriptions/{subscription}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::post('subscriptions/{subscription}/activate', [SubscriptionController::class, 'activate'])->name('subscriptions.activate');
        Route::post('subscriptions/{subscription}/reject', [SubscriptionController::class, 'reject'])->name('subscriptions.reject');
        Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
        Route::post('subscriptions/{subscription}/renew', [SubscriptionController::class, 'renew'])->name('subscriptions.renew');

        Route::get('change-password', [ChangePasswordController::class, 'edit'])->name('change-password.edit');
        Route::put('change-password', [ChangePasswordController::class, 'update'])->name('change-password.update');

        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('settings/reveal-api-key', [SettingController::class, 'revealApiKey'])->name('settings.reveal-api-key');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

        Route::get('system/status', SystemStatusController::class)->name('system.status');
    });
