<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request, SubscriptionService $service): View
    {
        $service->expireOverdue();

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
}
