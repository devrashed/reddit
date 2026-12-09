<?php

namespace App\Services\Rbac;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SuperAdministratorGuard
{
    /**
     * Count administrators that are valid, active Super Administrators.
     *
     * A member, inactive account, delegated role, or custom role never counts.
     */
    public function countActive(): int
    {
        return User::query()
            ->where('usertype', 'Administrator')
            ->where('is_active', true)
            ->whereHas('roles', function ($query): void {
                $query->where('slug', Role::SUPER_ADMIN_SLUG)
                    ->where('is_system', true);
            })
            ->count();
    }

    /**
     * Run a mutation that may remove Super Administrator identity.
     *
     * The protected role row is locked first so concurrent deactivations and
     * role removals are serialized. If the resulting state has no active Super
     * Administrator, the transaction is rolled back.
     *
     * @template TReturn
     *
     * @param  Closure(User): TReturn  $mutation
     * @return TReturn
     */
    public function mutate(User $target, Closure $mutation, string $errorKey = 'roles'): mixed
    {
        return DB::transaction(function () use ($target, $mutation, $errorKey): mixed {
            // Lock the protected role row so concurrent role/status mutations
            // serialize through the same invariant check.
            Role::query()
                ->where('slug', Role::SUPER_ADMIN_SLUG)
                ->lockForUpdate()
                ->first();

            $lockedTarget = User::query()
                ->lockForUpdate()
                ->findOrFail($target->getKey());

            $result = $mutation($lockedTarget);

            if ($this->countActive() === 0) {
                throw ValidationException::withMessages([
                    $errorKey => 'At least one active Super Administrator must remain in the system.',
                ]);
            }

            return $result;
        });
    }
}
