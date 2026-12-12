<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * usertype and is_admin are server-managed authorization fields and are
     * intentionally excluded. Trusted provisioning code must use forceFill().
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    /**
     * @var Collection<int, Role>|null
     */
    private ?Collection $rolesWithPermissionsCache = null;

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'pending_email_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'pending_email_expires_at' => 'datetime',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Determine whether the account is an administrator.
     *
     * The users.usertype column is the authoritative role source.
     */
    public function isAdministrator(): bool
    {
        return $this->usertype === 'Administrator';
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)
            ->withPivot(['assigned_by', 'assigned_at']);
    }

    public function hasRole(string $slug): bool
    {
        return $this->rolesWithPermissions()->contains(
            fn (Role $role): bool => $role->slug === $slug
        );
    }

    public function hasPermissionTo(string $permission): bool
    {
        if (! $this->is_active || ! $this->isAdministrator()) {
            return false;
        }

        if ($this->isSuperAdministrator()) {
            return true;
        }

        return in_array($permission, $this->permissionSlugs(), true);
    }

    public function isSuperAdministrator(): bool
    {
        if (! $this->is_active || ! $this->isAdministrator()) {
            return false;
        }

        return $this->rolesWithPermissions()->contains(
            fn (Role $role): bool => $role->isSuperAdmin()
        );
    }

    /**
     * @return list<string>
     */
    public function permissionSlugs(): array
    {
        return $this->rolesWithPermissions()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))
            ->unique()
            ->values()
            ->all();
    }

    public function forgetPermissionCache(): void
    {
        $this->rolesWithPermissionsCache = null;
    }

    /**
     * @return Collection<int, Role>
     */
    private function rolesWithPermissions(): Collection
    {
        return $this->rolesWithPermissionsCache ??= $this->roles()
            ->with('permissions')
            ->get();
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasOne<Subscription, $this>
     */
    public function latestSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    /**
     * @return HasMany<BillingCustomer, $this>
     */
    public function billingCustomers(): HasMany
    {
        return $this->hasMany(BillingCustomer::class);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeSearchNameOrEmail(Builder $query, string $search): Builder
    {
        if ($search === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($search): void {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        });
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeRole(Builder $query, ?string $role): Builder
    {
        return match ($role) {
            'admin' => $query->where('usertype', 'Administrator'),
            'member' => $query->where('usertype', '!=', 'Administrator'),
            default => $query,
        };
    }
}
