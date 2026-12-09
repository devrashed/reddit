<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdministratorStatusRequest;
use App\Http\Requests\Admin\StoreAdministratorRequest;
use App\Http\Requests\Admin\UpdateAdministratorRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Rbac\AdminAuditLogger;
use App\Services\Rbac\RbacAuthority;
use App\Services\Rbac\SuperAdministratorGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdministratorController extends Controller
{
    public function __construct(
        private readonly RbacAuthority $authority,
        private readonly SuperAdministratorGuard $guard,
        private readonly AdminAuditLogger $audit
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? '';

        $administrators = User::query()
            ->where('usertype', 'Administrator')
            ->with('roles.permissions')
            ->searchNameOrEmail($search)
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $actor = $request->user();
        $state = $this->authority->authoritativeState($actor);

        $manageable = $administrators->getCollection()
            ->mapWithKeys(fn (User $administrator): array => [
                $administrator->getKey() => $this->authority->canManageAdministrator($actor, $administrator, $state),
            ])
            ->all();

        return view('admin.administrators.index', [
            'administrators' => $administrators,
            'search' => $search,
            'status' => $status,
            'manageable' => $manageable,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.administrators.create', [
            'assignableRoles' => $this->authority->assignableRoles($request->user()),
        ]);
    }

    public function store(StoreAdministratorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $actor = $request->user();
        $state = $this->authority->authoritativeState($actor);
        $roles = $this->resolveRoles($request, $data['roles'], $state);

        $administrator = DB::transaction(function () use ($actor, $data, $roles): User {
            $currentState = $this->authority->authoritativeState($actor);
            $roles = $this->lockAndAssertRoles($roles, $currentState);

            $administrator = new User;
            $administrator->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'usertype' => 'Administrator',
                'is_admin' => true,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'email_verified_at' => now(),
            ])->save();

            $administrator->roles()->sync($this->roleSyncPayload($roles, $actor));

            $this->audit->log($actor, 'administrator.created', $administrator, [
                'email' => $administrator->email,
                'is_active' => (bool) $administrator->is_active,
                'roles' => $roles->pluck('slug')->sort()->values()->all(),
            ]);

            return $administrator;
        });

        return redirect()
            ->route('admin.administrators.index')
            ->with('success', 'Administrator account created successfully.');
    }

    public function edit(Request $request, User $user): View
    {
        abort_unless($user->isAdministrator(), 404);

        $state = $this->authority->authoritativeState($request->user());

        abort_unless(
            $this->authority->canManageAdministrator($request->user(), $user, $state),
            403,
            'You may not manage this administrator account.'
        );

        $user->load('roles.permissions');

        return view('admin.administrators.edit', [
            'administrator' => $user,
            'assignableRoles' => $this->authority->assignableRoles($request->user()),
        ]);
    }

    public function update(UpdateAdministratorRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdministrator(), 404);

        $actor = $request->user();
        $state = $this->authority->authoritativeState($actor);

        abort_unless(
            $this->authority->canManageAdministrator($actor, $user, $state),
            403,
            'You may not manage this administrator account.'
        );

        $data = $request->validated();
        $roles = $this->resolveRoles($request, $data['roles'], $state);

        $this->guard->mutate($user, function (User $locked) use ($actor, $data, $roles): void {
            $currentState = $this->authority->authoritativeState($actor);

            abort_unless(
                $this->authority->canManageAdministrator($actor, $locked, $currentState),
                403,
                'You may not manage this administrator account.'
            );

            $roles = $this->lockAndAssertRoles($roles, $currentState);

            $before = [
                'name' => $locked->name,
                'email' => $locked->email,
                'roles' => $locked->roles()->pluck('slug')->sort()->values()->all(),
            ];

            $locked->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            $locked->roles()->sync($this->roleSyncPayload($roles, $actor));
            $locked->forgetPermissionCache();

            if ($actor->is($locked)) {
                $actor->forgetPermissionCache();
            }

            $afterRoles = $locked->roles()->pluck('slug')->sort()->values()->all();

            $changes = [];

            if ($before['name'] !== $locked->name) {
                $changes['name'] = ['from' => $before['name'], 'to' => $locked->name];
            }

            if ($before['email'] !== $locked->email) {
                $changes['email'] = ['from' => $before['email'], 'to' => $locked->email];
            }

            $this->audit->log($actor, 'administrator.updated', $locked, [
                'changes' => $changes,
                'roles' => [
                    'before' => $before['roles'],
                    'after' => $afterRoles,
                ],
            ]);
        }, 'roles');

        return redirect()
            ->route('admin.administrators.index')
            ->with('success', 'Administrator account updated successfully.');
    }

    public function updateStatus(AdministratorStatusRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdministrator(), 404);

        $actor = $request->user();
        $state = $this->authority->authoritativeState($actor);

        abort_unless(
            $this->authority->canManageAdministrator($actor, $user, $state),
            403,
            'You may not manage this administrator account.'
        );

        $isActive = $request->boolean('is_active');
        $changed = false;

        $this->guard->mutate($user, function (User $locked) use ($actor, $isActive, &$changed): void {
            $currentState = $this->authority->authoritativeState($actor);

            abort_unless(
                $this->authority->canManageAdministrator($actor, $locked, $currentState),
                403,
                'You may not manage this administrator account.'
            );

            if ((bool) $locked->is_active === $isActive) {
                return;
            }

            $from = (bool) $locked->is_active;
            $locked->update(['is_active' => $isActive]);

            if ($actor->is($locked)) {
                $actor->forgetPermissionCache();
            }

            $this->audit->log($actor, 'administrator.status_changed', $locked, [
                'from' => $from,
                'to' => $isActive,
            ]);

            $changed = true;
        }, 'is_active');

        if (! $changed) {
            return back()->with(
                'warning',
                $isActive
                    ? 'This administrator account is already active.'
                    : 'This administrator account is already deactivated.'
            );
        }

        return back()->with(
            'success',
            $isActive
                ? 'Administrator account activated.'
                : 'Administrator account deactivated.'
        );
    }

    /**
     * @param  array<int, mixed>  $roleIds
     * @param  array{isSuperAdministrator: bool, permissions: list<string>}  $state
     * @return Collection<int, Role>
     */
    private function resolveRoles(Request $request, array $roleIds, array $state): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $roleIds)));

        $roles = Role::query()
            ->with('permissions')
            ->whereIn('id', $ids)
            ->get();

        if ($roles->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'roles' => 'One or more selected roles no longer exist.',
            ]);
        }

        $this->assertRolesAssignable($roles, $state, $request->user());

        return $roles;
    }

    /**
     * @param  Collection<int, Role>  $roles
     * @param  array{isSuperAdministrator: bool, permissions: list<string>}  $state
     * @return Collection<int, Role>
     */
    private function lockAndAssertRoles(Collection $roles, array $state): Collection
    {
        $locked = Role::query()
            ->with('permissions')
            ->whereIn('id', $roles->pluck('id'))
            ->lockForUpdate()
            ->get();

        if ($locked->count() !== $roles->count()) {
            throw ValidationException::withMessages([
                'roles' => 'One or more selected roles no longer exist.',
            ]);
        }

        $this->assertRolesAssignable($locked, $state);

        return $locked;
    }

    /**
     * @param  Collection<int, Role>  $roles
     * @param  array{isSuperAdministrator: bool, permissions: list<string>}  $state
     */
    private function assertRolesAssignable(Collection $roles, array $state, ?User $actor = null): void
    {
        $actor ??= request()->user();

        abort_unless(
            $state['isSuperAdministrator'] || in_array('admins.manage', $state['permissions'], true),
            403,
            'You no longer have permission to manage administrators.'
        );

        foreach ($roles as $role) {
            abort_unless(
                $this->authority->canAssignRole($actor, $role, $state),
                403,
                'You may not assign a system role, a protected permission, or permissions outside your own effective authority.'
            );
        }
    }

    /**
     * @param  Collection<int, Role>  $roles
     * @return array<int, array{assigned_by: int, assigned_at: Carbon}>
     */
    private function roleSyncPayload(Collection $roles, User $actor): array
    {
        $payload = [];

        foreach ($roles as $role) {
            $payload[$role->getKey()] = [
                'assigned_by' => $actor->getKey(),
                'assigned_at' => now(),
            ];
        }

        return $payload;
    }
}
