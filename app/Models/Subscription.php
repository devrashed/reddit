<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'package_id',
        'status',
        'starts_at',
        'expires_at',
        'activated_at',
        'activated_by',
        'admin_note',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<SubscriptionPackage, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPackage::class, 'package_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function activatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Pending->value);
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Active->value);
    }

    /**
     * Active subscriptions whose expiry is still in the future, or lifetime.
     *
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Active->value)
            ->where(function (Builder $query): void {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Active subscriptions whose start date is still in the future.
     *
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Active->value)
            ->whereNotNull('starts_at')
            ->where('starts_at', '>', now())
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Active subscriptions past their expiry date.
     *
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Active->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());
    }

    /**
     * Filter by an optional status value.
     *
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeWithStatus(Builder $query, ?string $status): Builder
    {
        return $query->when(
            $status !== null && $status !== '',
            fn (Builder $query): Builder => $query->where('status', $status)
        );
    }

    /**
     * Search records by the related user's name or email.
     *
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function scopeSearchUser(Builder $query, string $search): Builder
    {
        if ($search === '') {
            return $query;
        }

        return $query->whereHas('user', function (Builder $userQuery) use ($search): void {
            $userQuery->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        });
    }

    public function isLifetime(): bool
    {
        $package = $this->package;

        return $package !== null
            ? $package->isLifetime()
            : $this->expires_at === null;
    }

    public function hasExpiredByTime(): bool
    {
        return $this->status === SubscriptionStatus::Active
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    public function effectiveStatus(): SubscriptionStatus
    {
        return $this->hasExpiredByTime()
            ? SubscriptionStatus::Expired
            : $this->status;
    }
}
