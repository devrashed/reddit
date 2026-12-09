<?php

namespace App\Services\Rbac;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;

class RbacAuthority
{
    /**
     * @return list<string>
     */
    public function protectedPermissions(): array
    {
        return array_values(config('rbac.protected_permissions', []));
    }

    public function isProtectedPermission(string $slug): bool
    {
        return in_array($slug, $this->protectedPermissions(), true);
    }

    /**
     * Resolve the actor's current authority from the database.
     *
     * This deliberately bypasses the request-scoped User permission memo so
     * delegation decisions never rely on stale role assignments.
     *
     * @return array{isSuperAdministrator: bool, permissions: list<string>}
     */
    public function authoritativeState(User $actor): array
    {
        $fresh = User::query()
            ->select(['id', 'usertype', 'is_active'])
            ->find($actor->getKey());

        if ($fresh === null || ! $fresh->is_active || ! $fresh->isAdministrator()) {
            return [
                'isSuperAdministrator' => false,
                'permissions' => [],
            ];
        }

        $roles = $fresh->roles()->with('permissions')->get();
        $isSuper = $roles->contains(fn (Role $role): bool => $role->isSuperAdmin());

        $permissions = $isSuper
            ? array_keys(config('rbac.permissions', []))
            : $roles
                ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))
                ->unique()
                ->values()
                ->all();

        return [
            'isSuperAdministrator' => $isSuper,
            'permissions' => $permissions,
        ];
    }

    public function roleHasProtectedPermissions(Role $role): bool
    {
        return array_intersect(
            $this->permissionSlugsForRole($role),
            $this->protectedPermissions()
        ) !== [];
    }

    /**
     * Determine whether every permission on the role is held by the actor.
     *
     * @param  list<string>  $permissions
     */
    public function rolePermissionsAreSubsetOf(Role $role, array $permissions): bool
    {
        return array_diff($this->permissionSlugsForRole($role), $permissions) === [];
    }

    /**
     * Roles the actor is permitted to assign to an administrator account.
     *
     * @return Collection<int, Role>
     */
    public function assignableRoles(User $actor): Collection
    {
        $roles = Role::query()
            ->with('permissions')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $state = $this->authoritativeState($actor);

        if ($state['isSuperAdministrator']) {
            return $roles->values();
        }

        return $roles
            ->reject(fn (Role $role): bool => ! $this->canAssignRole($actor, $role, $state))
            ->values();
    }

    /**
     * @param  array{isSuperAdministrator: bool, permissions: list<string>}|null  $state
     */
    public function canAssignRole(User $actor, Role $role, ?array $state = null): bool
    {
        $state ??= $this->authoritativeState($actor);

        if ($state['isSuperAdministrator']) {
            return true;
        }

        return ! $role->isSystemRole()
            && ! $this->roleHasProtectedPermissions($role)
            && $this->rolePermissionsAreSubsetOf($role, $state['permissions']);
    }

    /**
     * Determine whether the actor may change the role record itself.
     *
     * System roles are always read-only. Custom roles containing protected
     * permissions can only be changed by a Super Administrator.
     *
     * @param  array{isSuperAdministrator: bool, permissions: list<string>}|null  $state
     */
    public function canModifyRole(User $actor, Role $role, ?array $state = null): bool
    {
        $state ??= $this->authoritativeState($actor);

        if ($role->isSystemRole()) {
            return false;
        }

        if ($state['isSuperAdministrator']) {
            return true;
        }

        return in_array('roles.manage', $state['permissions'], true)
            && ! $this->roleHasProtectedPermissions($role);
    }

    /**
     * Determine whether the actor may manage this administrator account.
     *
     * Delegated administrators may only manage accounts whose roles they could
     * assign themselves, excluding system roles and protected permissions.
     *
     * @param  array{isSuperAdministrator: bool, permissions: list<string>}|null  $state
     */
    public function canManageAdministrator(User $actor, User $target, ?array $state = null): bool
    {
        if (! $target->isAdministrator()) {
            return false;
        }

        $state ??= $this->authoritativeState($actor);

        if ($state['isSuperAdministrator']) {
            return true;
        }

        if (! in_array('admins.manage', $state['permissions'], true)) {
            return false;
        }

        $target->loadMissing('roles.permissions');

        return $target->roles->every(
            fn (Role $role): bool => ! $role->isSystemRole()
                && ! $this->roleHasProtectedPermissions($role)
                && $this->rolePermissionsAreSubsetOf($role, $state['permissions'])
        );
    }

    /**
     * @return list<string>
     */
    private function permissionSlugsForRole(Role $role): array
    {
        $role->loadMissing('permissions');

        return $role->permissions
            ->pluck('slug')
            ->unique()
            ->values()
            ->all();
    }
}
