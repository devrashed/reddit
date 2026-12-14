<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'payment_details',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'package_snapshot' => 'array',
            'payment_details' => 'array',
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Checkouts that must stop a second purchase: a live one, or a verified
     * payment that has not been turned into a subscription yet.
     *
     * @param  Builder<SubscriptionCheckout>  $query
     */
    public function scopeBlockingNewRequests(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->whereIn('status', ['paid', 'needs_review'])
                ->orWhere(function (Builder $query): void {
                    $query->whereIn('status', ['processing', 'created'])
                        ->where('expires_at', '>', now());
                });
        });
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
