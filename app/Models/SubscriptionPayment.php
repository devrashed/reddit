<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPayment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'subscription_id',
        'provider',
        'environment',
        'provider_transaction_id',
        'provider_subscription_id',
        'kind',
        'status',
        'subtotal',
        'tax',
        'discount',
        'total',
        'currency',
        'paid_at',
        'receipt_url',
        'invoice_number',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return HasMany<PaddleAdjustment, $this>
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(PaddleAdjustment::class);
    }
}
