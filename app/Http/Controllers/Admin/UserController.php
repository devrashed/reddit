<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStatusRequest;
use App\Models\User;
use App\Notifications\AccountStatusChangedNotification;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class UserController extends Controller
{
    public function index(Request $request, SubscriptionService $service): View
    {
        if ($request->user()?->can('subscriptions.expire')) {
            $service->expireOverdue();
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::in(['admin', 'member'])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $role = $filters['role'] ?? '';

        $users = User::query()
            ->with(['latestSubscription.package'])
            ->searchNameOrEmail($search)
            ->role($role)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'totalUsers' => User::query()->count(),
            'filters' => [
                'search' => $search,
                'role' => $role,
            ],
        ]);
    }

    public function updateStatus(UserStatusRequest $request, User $user): RedirectResponse
    {
        if ($user->isAdministrator()) {
            return back()->with('warning', 'Administrator accounts cannot be deactivated.');
        }

        $isActive = $request->boolean('is_active');

        if ((bool) $user->is_active === $isActive) {
            return back()->with(
                'warning',
                $isActive ? 'This account is already active.' : 'This account is already deactivated.'
            );
        }

        $user->update(['is_active' => $isActive]);

        try {
            $user->notify(new AccountStatusChangedNotification($isActive));
        } catch (Throwable $exception) {
            Log::warning('Account status notification failed.', [
                'user_id' => $user->getKey(),
                'exception' => $exception::class,
            ]);

            return back()->with(
                'warning',
                'Account status updated, but the notification email could not be sent.'
            );
        }

        return back()->with(
            'success',
            $isActive ? 'User account activated.' : 'User account deactivated.'
        );
    }
}
