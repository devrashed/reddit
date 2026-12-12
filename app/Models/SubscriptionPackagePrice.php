<?php

namespace App\Models;

use App\Enums\SubscriptionBillingType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPackagePrice extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'subscription_package_id',
        'provider',
        'environment',
        'product_id',
        'price_id',
        'billing_type',
        'currency',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'billing_type' => SubscriptionBillingType::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SubscriptionPackage, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPackage::class, 'subscription_package_id');
    }

    /**
     * @param  Builder<SubscriptionPackagePrice>  $query
     * @return Builder<SubscriptionPackagePrice>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<SubscriptionPackagePrice>  $query
     * @return Builder<SubscriptionPackagePrice>
     */
    public function scopeForEnvironment(Builder $query, string $environment): Builder
    {
        return $query->where('environment', $environment);
    }
}
