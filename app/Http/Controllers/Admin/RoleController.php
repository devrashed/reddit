<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Rbac\AdminAuditLogger;
use App\Services\Rbac\RbacAuthority;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        private readonly RbacAuthority $authority,
        private readonly AdminAuditLogger $audit
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));

        $roles = Role::query()
            ->with('permissions')
            ->withCount(['permissions', 'users'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $actor = $request->user();
        $state = $this->authority->authoritativeState($actor);
        $canManage = $state['isSuperAdministrator']
            || in_array('roles.manage', $state['permissions'], true);

        $modifiableRoles = $roles->getCollection()
            ->mapWithKeys(fn (Role $role): array => [
                $role->getKey() => $canManage && $this->authority->canModifyRole($actor, $role, $state),
            ])
            ->all();

        return view('admin.roles.index', [
            'roles' => $roles,
            'search' => $search,
            'modifiableRoles' => $modifiableRoles,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.roles.create', $this->formData($request));
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $permissionSlugs = $this->permissionSlugs($data['permissions'] ?? []);
        $actor = $request->user();

        DB::transaction(function () use ($actor, $data, $permissionSlugs): void {
            $this->ensureCanGrantPermissions($actor, $permissionSlugs);

            $role = Role::query()->create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'is_system' => false,
                'sort_order' => ((int) Role::query()->max('sort_order')) + 1,
            ]);

            $role->permissions()->sync($this->permissionIds($permissionSlugs));

            $this->audit->log($actor, 'role.created', $role, [
                'slug' => $role->slug,
                'permissions' => $role->permissions()->pluck('slug')->sort()->values()->all(),
            ]);
        });

        $actor->forgetPermissionCache();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role created successfully.');
    }

    public function edit(Request $request, Role $role): View
    {
        return view('admin.roles.edit', $this->formData($request, $role));
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        abort_if($role->isSystemRole(), 403, 'System roles are protected and cannot be modified.');

        $data = $request->validated();
        $permissionSlugs = $this->permissionSlugs($data['permissions'] ?? []);
        $actor = $request->user();

        DB::transaction(function () use ($actor, $role, $data, $permissionSlugs): void {
            $locked = Role::query()->lockForUpdate()->findOrFail($role->getKey());

            abort_if($locked->isSystemRole(), 403, 'System roles are protected and cannot be modified.');

            $state = $this->authority->authoritativeState($actor);

            abort_unless(
                $this->authority->canModifyRole($actor, $locked, $state),
                403,
                'You may not modify a role containing protected permissions.'
            );

            $before = $locked->permissions()->pluck('slug')->sort()->values()->all();

            $this->ensureCanGrantPermissions($actor, $permissionSlugs, $before, $state);

            $locked->update([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
            ]);

            $locked->permissions()->sync($this->permissionIds($permissionSlugs));

            $this->audit->log($actor, 'role.updated', $locked, [
                'slug' => $locked->slug,
                'permissions' => [
                    'before' => $before,
                    'after' => $locked->permissions()->pluck('slug')->sort()->values()->all(),
                ],
            ]);
        });

        $actor->forgetPermissionCache();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role updated successfully.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->isSystemRole(), 403, 'System roles are protected and cannot be deleted.');

        $actor = $request->user();

        DB::transaction(function () use ($actor, $role): void {
            $locked = Role::query()->lockForUpdate()->findOrFail($role->getKey());

            abort_if($locked->isSystemRole(), 403, 'System roles are protected and cannot be deleted.');

            $state = $this->authority->authoritativeState($actor);

            abort_unless(
                $this->authority->canModifyRole($actor, $locked, $state),
                403,
                'You may not delete a role containing protected permissions.'
            );

            $snapshot = [
                'slug' => $locked->slug,
                'permissions' => $locked->permissions()->pluck('slug')->sort()->values()->all(),
            ];

            $this->audit->log($actor, 'role.deleted', $locked, $snapshot);

            $locked->delete();
        });

        $actor->forgetPermissionCache();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, ?Role $role = null): array
    {
        $actor = $request->user();
        $state = $this->authority->authoritativeState($actor);
        $isSystem = $role?->isSystemRole() ?? false;
        $canManage = $state['isSuperAdministrator']
            || in_array('roles.manage', $state['permissions'], true);
        $canModify = $canManage && ($role === null || $this->authority->canModifyRole($actor, $role, $state));

        if ($role !== null) {
            $role->load('permissions');
        }

        $existingPermissions = $role?->permissions->pluck('slug')->all() ?? [];

        $assignablePermissions = $state['isSuperAdministrator']
            ? array_keys(config('rbac.permissions', []))
            : array_values(array_intersect(
                array_keys(config('rbac.permissions', [])),
                $state['permissions']
            ));

        if (! $state['isSuperAdministrator']) {
            $assignablePermissions = array_values(array_diff(
                $assignablePermissions,
                $this->authority->protectedPermissions()
            ));
        }

        $assignablePermissions = array_values(array_unique(array_merge(
            $assignablePermissions,
            $existingPermissions
        )));

        return [
            'role' => $role,
            'permissionGroups' => $this->permissionGroups(),
            'selectedPermissions' => old(
                'permissions',
                $existingPermissions
            ),
            'assignablePermissions' => $assignablePermissions,
            'canModify' => $canModify,
            'isSystem' => $isSystem,
        ];
    }

    /**
     * @return array<string, list<array{slug: string, name: string, description: ?string, protected: bool}>>
     */
    private function permissionGroups(): array
    {
        $groups = [];

        foreach (config('rbac.permissions', []) as $slug => $metadata) {
            $groups[$metadata['module']][] = [
                'slug' => $slug,
                'name' => $metadata['name'],
                'description' => $metadata['description'] ?? null,
                'protected' => $this->authority->isProtectedPermission($slug),
            ];
        }

        return $groups;
    }

    /**
     * @param  array<int, mixed>  $permissions
     * @return list<string>
     */
    private function permissionSlugs(array $permissions): array
    {
        return array_values(array_unique(array_filter(
            $permissions,
            fn (mixed $permission): bool => is_string($permission) && $permission !== ''
        )));
    }

    /**
     * @param  list<string>  $slugs
     * @return list<int>
     */
    private function permissionIds(array $slugs): array
    {
        return Permission::query()
            ->whereIn('slug', $slugs)
            ->pluck('id')
            ->all();
    }

    /**
     * Enforce that a delegated role manager may not grant permissions outside
     * their own current effective authority, and may never grant protected
     * permissions even when they personally hold them.
     *
     * @param  list<string>  $submitted
     * @param  list<string>  $existing
     * @param  array{isSuperAdministrator: bool, permissions: list<string>}|null  $state
     */
    private function ensureCanGrantPermissions(
        User $actor,
        array $submitted,
        array $existing = [],
        ?array $state = null
    ): void {
        $state ??= $this->authority->authoritativeState($actor);

        abort_unless(
            $state['isSuperAdministrator'] || in_array('roles.manage', $state['permissions'], true),
            403,
            'You no longer have permission to manage roles.'
        );

        if ($state['isSuperAdministrator']) {
            return;
        }

        $granted = array_values(array_diff($submitted, $existing));

        $protected = array_values(array_intersect(
            $granted,
            $this->authority->protectedPermissions()
        ));

        abort_if(
            $protected !== [],
            403,
            'Only a Super Administrator can grant protected permissions.'
        );

        $outsideAuthority = array_values(array_diff($granted, $state['permissions']));

        abort_if(
            $outsideAuthority !== [],
            403,
            'You may not grant permissions outside your own effective authority.'
        );
    }
}
