<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountDeletionRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectAccountDeletionRequest;
use App\Models\AccountDeletionRequest;
use App\Services\Account\AccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountDeletionRequestController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_column(AccountDeletionRequestStatus::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));

        $requests = AccountDeletionRequest::query()
            ->with(['user:id,name,email', 'reviewer:id,name'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->whereHas('user', fn ($user) => $user->searchNameOrEmail($search)))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.account-deletions.index', [
            'requests' => $requests,
            'statuses' => AccountDeletionRequestStatus::cases(),
            'status' => $filters['status'] ?? '',
            'search' => $search,
            'pendingCount' => AccountDeletionRequest::query()->where('status', AccountDeletionRequestStatus::Pending->value)->count(),
        ]);
    }

    public function show(AccountDeletionRequest $deletionRequest): View
    {
        $deletionRequest->load(['user.latestSubscription.package', 'reviewer:id,name']);

        return view('admin.account-deletions.show', ['deletionRequest' => $deletionRequest]);
    }

    public function approve(Request $request, AccountDeletionRequest $deletionRequest, AccountDeletionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('account_deletions.approve'), 403);

        $service->approve($deletionRequest, $request->user());

        return redirect()->route('admin.account-deletions.show', $deletionRequest)
            ->with('success', 'Request approved. The account has NOT been deleted; deletion is a separate step.');
    }

    public function execute(Request $request, AccountDeletionRequest $deletionRequest, AccountDeletionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('account_deletions.execute'), 403);

        $service->execute($deletionRequest, $request->user());

        return redirect()->route('admin.account-deletions.show', $deletionRequest)
            ->with('success', 'Account anonymised and the request completed.');
    }

    public function reject(RejectAccountDeletionRequest $request, AccountDeletionRequest $deletionRequest, AccountDeletionService $service): RedirectResponse
    {
        $service->reject($deletionRequest, $request->user(), $request->validated('rejection_reason'));

        return redirect()->route('admin.account-deletions.show', $deletionRequest)->with('success', 'Request rejected.');
    }
}
