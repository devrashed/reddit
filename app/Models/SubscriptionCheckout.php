<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionCheckout extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'subscription_package_id',
        'provider',
        'environment',
        'provider_transaction_id',
        'idempotency_key',
        'provider_product_id',
        'provider_price_id',
        'amount',
        'currency',
        'checkout_url',
        'status',
        'failure_reason',
        'package_snapshot',
        'expires_at',
        'subscription_id',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'package_snapshot' => 'array',
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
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
        return $this->belongsTo(SubscriptionPackage::class, 'subscription_package_id');
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
