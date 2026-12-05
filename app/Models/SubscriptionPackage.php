<?php

namespace App\Models;

use App\Enums\SubscriptionBillingType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\SubscriptionPackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPackage extends Model
{
    /** @use HasFactory<SubscriptionPackageFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'price',
        'billing_type',
        'duration_days',
        'description',
        'features',
        'is_featured',
        'badge',
        'is_active',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'billing_type' => SubscriptionBillingType::class,
            'duration_days' => 'integer',
            'features' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Limit the query to active packages in display order.
     *
     * @param  Builder<SubscriptionPackage>  $query
     * @return Builder<SubscriptionPackage>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function isLifetime(): bool
    {
        return $this->duration_days === null;
    }

    public function formattedPrice(): string
    {
        $price = number_format((float) $this->price, 2, '.', ',');
        $price = rtrim(rtrim($price, '0'), '.');

        return '$'.$price;
    }

    public function billingLabel(): string
    {
        return $this->billing_type->label();
    }

    public function ctaLabel(): string
    {
        return $this->isLifetime()
            ? 'Get '.$this->name.' Access'
            : 'Choose '.$this->name;
    }

    /**
     * Calculate the expiry for a subscription that starts at the given time.
     *
     * Monthly packages use their stored 30-day duration. Lifetime packages
     * return null because they never expire.
     */
    public function expiresAtFrom(CarbonInterface $startsAt): ?CarbonImmutable
    {
        if ($this->isLifetime()) {
            return null;
        }

        return CarbonImmutable::createFromInterface($startsAt)->addDays($this->duration_days);
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'package_id');
    }
}
