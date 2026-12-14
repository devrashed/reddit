<?php

use App\Http\Controllers\Account\PaddleCheckoutController;
use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\AccountExportController;
use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\AccountProfileController;
use App\Http\Controllers\AccountStatusController;
use App\Http\Controllers\AccountSubscriptionController;
use App\Http\Controllers\Admin\AccountDeletionRequestController;
use App\Http\Controllers\Admin\AdministratorController;
use App\Http\Controllers\Admin\AiAnalysisController;
use App\Http\Controllers\Admin\BusinessIdeaController;
use App\Http\Controllers\Admin\ChangePasswordController;
use App\Http\Controllers\Admin\CollectionLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PainPointController;
use App\Http\Controllers\Admin\RedditImportController;
use App\Http\Controllers\Admin\RedditPostController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SubredditController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\SubscriptionPackageController;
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
    ->middleware(['signed', 'throttle:6,1,verification-verify'])
    ->name('verification.verify');

Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
    ->middleware('throttle:3,1,verification-send')
    ->name('verification.send');

Route::get('dashboard', UserDashboardController::class)
    ->middleware(['auth', 'member.verified'])
    ->name('dashboard');

Route::get('dashboard/opportunities/{redditPost}', MemberOpportunityController::class)
    ->middleware(['auth', 'member.verified', 'subscription.active'])
    ->name('member.opportunities.show');

// Billing, checkout and verification stay reachable while the email is unverified.
Route::get('billing', MemberBillingController::class)
    ->middleware('auth')
    ->name('billing');

Route::get('account', AccountStatusController::class)
    ->middleware(['auth', 'member.verified'])
    ->name('account.show');

Route::get('account/change-password', [AccountPasswordController::class, 'edit'])
    ->middleware(['auth', 'member.verified'])
    ->name('account.password.edit');

Route::put('account/change-password', [AccountPasswordController::class, 'update'])
    ->middleware(['auth', 'member.verified', 'throttle:5,1,password-change'])
    ->name('account.password.update');

Route::get('account/profile', [AccountProfileController::class, 'edit'])
    ->middleware('auth')
    ->name('account.profile.edit');

Route::put('account/profile', [AccountProfileController::class, 'updateName'])
    ->middleware(['auth', 'throttle:10,1,profile-update'])
    ->name('account.profile.update');

Route::post('account/email', [AccountProfileController::class, 'requestEmail'])
    ->middleware(['auth', 'throttle:5,1,email-change-request'])
    ->name('account.email.request');

Route::post('account/email/resend', [AccountProfileController::class, 'resendEmail'])
    ->middleware(['auth', 'throttle:3,1,email-change-resend'])
    ->name('account.email.resend');

Route::get('account/email/confirm/{token}', [AccountProfileController::class, 'confirmEmail'])
    ->middleware(['auth', 'throttle:6,1,email-change-confirm'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->name('account.email.confirm');

Route::get('account/deletion', [AccountDeletionController::class, 'show'])
    ->middleware('auth')
    ->name('account.deletion.show');

Route::post('account/deletion', [AccountDeletionController::class, 'store'])
    ->middleware(['auth', 'throttle:3,1,deletion-request'])
    ->name('account.deletion.store');

Route::post('account/deletion/{deletionRequest}/cancel', [AccountDeletionController::class, 'cancel'])
    ->middleware(['auth', 'throttle:6,1,deletion-cancel'])
    ->name('account.deletion.cancel');

Route::get('account/export', [AccountExportController::class, 'show'])
    ->middleware('auth')
    ->name('account.export.show');

Route::post('account/export', [AccountExportController::class, 'store'])
    ->middleware(['auth', 'throttle:3,60,data-export-request'])
    ->name('account.export.store');

Route::get('account/export/{export}/download', [AccountExportController::class, 'download'])
    ->middleware(['auth', 'throttle:20,1,data-export-download'])
    ->name('account.export.download');

Route::post('account/subscription', [AccountSubscriptionController::class, 'store'])
    ->middleware(['auth', 'member.verified', 'throttle:10,1'])
    ->name('account.subscription.store');

Route::get('account/checkout/continue', [PaddleCheckoutController::class, 'continue'])
    ->middleware(['auth', 'throttle:20,1,paddle-checkout-continue'])
    ->name('checkout.continue');

Route::post('account/checkout', [PaddleCheckoutController::class, 'store'])
    ->middleware(['auth', 'throttle:6,1,paddle-checkout'])
    ->name('checkout.store');

Route::get('account/checkout/result', [PaddleCheckoutController::class, 'result'])
    ->middleware('auth')
    ->name('checkout.result');

Route::post('account/subscription/{subscription}/cancel', [AccountSubscriptionController::class, 'cancel'])
    ->middleware(['auth', 'member.verified'])
    ->name('account.subscription.cancel');

Route::get('workspace', MemberWorkspaceController::class)
    ->middleware(['auth', 'member.verified', 'subscription.active'])
    ->name('member.workspace');

$adminMiddleware = ['auth', 'admin'];

if (config('auth.email_verification')) {
    $adminMiddleware[] = 'verified';
}

Route::middleware($adminMiddleware)
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::get('community-posts', [RedditPostController::class, 'index'])
            ->middleware('permission:posts.view')
            ->name('reddit-posts.index');
        Route::get('community-posts/{redditPost}', [RedditPostController::class, 'show'])
            ->middleware('permission:posts.view')
            ->name('reddit-posts.show');
        Route::get('community-posts/{redditPost}/analysis', [RedditPostController::class, 'analysis'])
            ->middleware('permission:posts.view')
            ->name('reddit-posts.analysis');
        Route::post('community-posts/{redditPost}/analyze', [RedditPostController::class, 'analyze'])
            ->middleware('permission:posts.analyze')
            ->name('reddit-posts.analyze');
        Route::post('community-posts/{redditPost}/reanalyze', [RedditPostController::class, 'reanalyze'])
            ->middleware('permission:posts.analyze')
            ->name('reddit-posts.reanalyze');

        Route::delete('community-posts/bulk', [RedditPostController::class, 'bulkDestroy'])
            ->middleware('permission:posts.delete')
            ->name('reddit-posts.bulk-destroy');
        Route::delete('community-posts/{redditPost}', [RedditPostController::class, 'destroy'])
            ->middleware('permission:posts.delete')
            ->name('reddit-posts.destroy');

        Route::get('pain-points', [PainPointController::class, 'index'])
            ->middleware('permission:pain_points.view')
            ->name('pain-points.index');
        Route::get('pain-points/{painPoint}', [PainPointController::class, 'show'])
            ->middleware('permission:pain_points.view')
            ->name('pain-points.show');
        Route::get('business-ideas', [BusinessIdeaController::class, 'index'])
            ->middleware('permission:business_ideas.view')
            ->name('business-ideas.index');
        Route::get('business-ideas/{businessIdea}', [BusinessIdeaController::class, 'show'])
            ->middleware('permission:business_ideas.view')
            ->name('business-ideas.show');

        Route::get('communities', [SubredditController::class, 'index'])
            ->middleware('permission:subreddits.view')
            ->name('subreddits.index');
        Route::get('communities/create', [SubredditController::class, 'create'])
            ->middleware('permission:subreddits.manage')
            ->name('subreddits.create');
        Route::post('communities', [SubredditController::class, 'store'])
            ->middleware('permission:subreddits.manage')
            ->name('subreddits.store');
        Route::get('communities/{subreddit}', [SubredditController::class, 'show'])
            ->middleware('permission:subreddits.view')
            ->name('subreddits.show');
        Route::get('communities/{subreddit}/edit', [SubredditController::class, 'edit'])
            ->middleware('permission:subreddits.manage')
            ->name('subreddits.edit');
        Route::put('communities/{subreddit}', [SubredditController::class, 'update'])
            ->middleware('permission:subreddits.manage')
            ->name('subreddits.update');
        Route::patch('communities/{subreddit}/status', [SubredditController::class, 'updateStatus'])
            ->middleware('permission:subreddits.manage')
            ->name('subreddits.status');
        Route::delete('communities/{subreddit}', [SubredditController::class, 'destroy'])
            ->middleware('permission:subreddits.delete')
            ->name('subreddits.destroy');

        Route::get('community-import', [RedditImportController::class, 'index'])
            ->middleware('permission:imports.view')
            ->name('reddit-import.index');
        Route::post('community-import', [RedditImportController::class, 'store'])
            ->middleware('permission:imports.run')
            ->name('reddit-import.store');

        Route::get('ai-analysis', [AiAnalysisController::class, 'index'])
            ->middleware('permission:ai_analysis.view')
            ->name('ai-analysis.index');
        Route::get('collection-logs', [CollectionLogController::class, 'index'])
            ->middleware('permission:collection_logs.view')
            ->name('collection-logs.index');

        Route::get('users', [UserController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('users.index');
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])
            ->middleware('permission:users.status')
            ->name('users.status');

        Route::get('administrators', [AdministratorController::class, 'index'])
            ->middleware('permission:admins.manage')
            ->name('administrators.index');
        Route::get('administrators/create', [AdministratorController::class, 'create'])
            ->middleware('permission:admins.manage')
            ->name('administrators.create');
        Route::post('administrators', [AdministratorController::class, 'store'])
            ->middleware('permission:admins.manage')
            ->name('administrators.store');
        Route::get('administrators/{user}/edit', [AdministratorController::class, 'edit'])
            ->middleware('permission:admins.manage')
            ->name('administrators.edit');
        Route::put('administrators/{user}', [AdministratorController::class, 'update'])
            ->middleware('permission:admins.manage')
            ->name('administrators.update');
        Route::patch('administrators/{user}/status', [AdministratorController::class, 'updateStatus'])
            ->middleware('permission:admins.manage')
            ->name('administrators.status');

        Route::get('roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.view')
            ->name('roles.index');
        Route::get('roles/create', [RoleController::class, 'create'])
            ->middleware('permission:roles.manage')
            ->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.manage')
            ->name('roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])
            ->middleware('permission:roles.view')
            ->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:roles.manage')
            ->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles.manage')
            ->name('roles.destroy');

        Route::get('packages', [SubscriptionPackageController::class, 'index'])
            ->middleware('permission:packages.view')
            ->name('packages.index');
        Route::get('packages/create', [SubscriptionPackageController::class, 'create'])
            ->middleware('permission:packages.manage')
            ->name('packages.create');
        Route::post('packages', [SubscriptionPackageController::class, 'store'])
            ->middleware('permission:packages.manage')
            ->name('packages.store');
        Route::get('packages/{package}/edit', [SubscriptionPackageController::class, 'edit'])
            ->middleware('permission:packages.manage')
            ->name('packages.edit');
        Route::put('packages/{package}', [SubscriptionPackageController::class, 'update'])
            ->middleware('permission:packages.manage')
            ->name('packages.update');
        Route::patch('packages/{package}/status', [SubscriptionPackageController::class, 'updateStatus'])
            ->middleware('permission:packages.status')
            ->name('packages.status');

        Route::get('account-deletions', [AccountDeletionRequestController::class, 'index'])
            ->middleware('permission:account_deletions.view')
            ->name('account-deletions.index');
        Route::get('account-deletions/{deletionRequest}', [AccountDeletionRequestController::class, 'show'])
            ->middleware('permission:account_deletions.view')
            ->name('account-deletions.show');
        Route::post('account-deletions/{deletionRequest}/approve', [AccountDeletionRequestController::class, 'approve'])
            ->middleware('permission:account_deletions.approve')
            ->name('account-deletions.approve');
        Route::post('account-deletions/{deletionRequest}/execute', [AccountDeletionRequestController::class, 'execute'])
            ->middleware('permission:account_deletions.execute')
            ->name('account-deletions.execute');
        Route::post('account-deletions/{deletionRequest}/reject', [AccountDeletionRequestController::class, 'reject'])
            ->middleware('permission:account_deletions.reject')
            ->name('account-deletions.reject');

        Route::get('subscriptions', [SubscriptionController::class, 'index'])
            ->middleware('permission:subscriptions.view')
            ->name('subscriptions.index');
        Route::post('subscriptions/expire-overdue', [SubscriptionController::class, 'expire'])
            ->middleware('permission:subscriptions.expire')
            ->name('subscriptions.expire');
        Route::get('subscriptions/{subscription}', [SubscriptionController::class, 'show'])
            ->middleware('permission:subscriptions.view')
            ->name('subscriptions.show');
        Route::post('subscriptions/{subscription}/activate', [SubscriptionController::class, 'activate'])
            ->middleware('permission:subscriptions.approve')
            ->name('subscriptions.activate');
        Route::post('subscriptions/{subscription}/reject', [SubscriptionController::class, 'reject'])
            ->middleware('permission:subscriptions.reject')
            ->name('subscriptions.reject');
        Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])
            ->middleware('permission:subscriptions.cancel')
            ->name('subscriptions.cancel');
        Route::post('subscriptions/{subscription}/renew', [SubscriptionController::class, 'renew'])
            ->middleware('permission:subscriptions.renew')
            ->name('subscriptions.renew');

        Route::get('change-password', [ChangePasswordController::class, 'edit'])->name('change-password.edit');
        Route::put('change-password', [ChangePasswordController::class, 'update'])->name('change-password.update');

        Route::get('settings', [SettingController::class, 'index'])
            ->middleware('permission:settings.view')
            ->name('settings.index');
        Route::post('settings/reveal-api-key', [SettingController::class, 'revealApiKey'])
            ->middleware('permission:settings.reveal_api_key')
            ->name('settings.reveal-api-key');
        Route::put('settings', [SettingController::class, 'update'])
            ->middleware('permission:settings.update')
            ->name('settings.update');

        Route::get('system/status', SystemStatusController::class)
            ->middleware('permission:system_status.view')
            ->name('system.status');
    });
