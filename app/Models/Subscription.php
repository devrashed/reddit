<?php

namespace App\Models;

use App\Enums\SubscriptionBillingType;
use App\Enums\SubscriptionStatus;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
            'package_snapshot' => 'array',
            'cancel_at_period_end' => 'boolean',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'next_billed_at' => 'datetime',
            'scheduled_change_at' => 'datetime',
            'last_provider_event_at' => 'datetime',
            'last_synced_at' => 'datetime',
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
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /**
     * @return HasMany<SubscriptionCheckout, $this>
     */
    public function checkouts(): HasMany
    {
        return $this->hasMany(SubscriptionCheckout::class);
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

    public function hasPackageSnapshot(): bool
    {
        return is_array($this->package_snapshot);
    }

    /**
     * Return historical package information from the activation snapshot,
     * or a read-only fallback to the current package for legacy records.
     *
     * @return array{
     *     package_name: string|null,
     *     package_slug: string|null,
     *     price: string|null,
     *     currency: string,
     *     billing_type: string|null,
     *     duration_days: int|null,
     *     features: list<string>
     * }
     */
    public function historicalPackage(): array
    {
        $snapshot = $this->package_snapshot;
        $package = $this->package;

        if (is_array($snapshot)) {
            $features = $snapshot['features'] ?? $package?->features ?? [];

            return [
                'package_name' => $snapshot['package_name'] ?? $package?->name,
                'package_slug' => $snapshot['package_slug'] ?? $package?->slug,
                'price' => isset($snapshot['price'])
                    ? number_format((float) $snapshot['price'], 2, '.', '')
                    : ($package ? number_format((float) $package->price, 2, '.', '') : null),
                'currency' => $snapshot['currency'] ?? 'USD',
                'billing_type' => $snapshot['billing_type'] ?? $package?->billing_type?->value,
                'duration_days' => array_key_exists('duration_days', $snapshot)
                    ? $snapshot['duration_days']
                    : $package?->duration_days,
                'features' => is_array($features) ? array_values($features) : [],
            ];
        }

        return [
            'package_name' => $package?->name,
            'package_slug' => $package?->slug,
            'price' => $package ? number_format((float) $package->price, 2, '.', '') : null,
            'currency' => 'USD',
            'billing_type' => $package?->billing_type?->value,
            'duration_days' => $package?->duration_days,
            'features' => array_values($package?->features ?? []),
        ];
    }

    public function historicalPackageName(): ?string
    {
        return $this->historicalPackage()['package_name'];
    }

    public function historicalPriceLabel(): ?string
    {
        $price = $this->historicalPackage()['price'];

        if ($price === null) {
            return null;
        }

        $amount = (float) $price;
        $decimals = floor($amount) === $amount ? 0 : 2;

        return '$'.number_format($amount, $decimals, '.', ',');
    }

    public function historicalBillingLabel(): ?string
    {
        $billing = $this->historicalPackage()['billing_type'];

        return $billing !== null
            ? SubscriptionBillingType::tryFrom((string) $billing)?->label()
            : null;
    }

    public function historicalDurationLabel(): string
    {
        $duration = $this->historicalPackage()['duration_days'];

        return $duration === null ? 'Lifetime' : ((int) $duration).' days';
    }

    /**
     * @return list<string>
     */
    public function historicalFeatures(): array
    {
        return $this->historicalPackage()['features'];
    }

    public function historicalIsLifetime(): bool
    {
        return $this->historicalPackage()['duration_days'] === null;
    }
}
