<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row per (subscription, notification type, expiry date) that was claimed for sending.
 * claim_token identifies the process that owns an unsent claim; claimed_at drives stale-claim recovery.
 */
class SubscriptionNotificationLog extends Model
{
    protected $table = 'subscription_notifications';

    /**
     * @var list<string>
     */
    protected $fillable = ['subscription_id', 'notification_type', 'expiry_date', 'claim_token', 'claimed_at', 'sent_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['expiry_date' => 'datetime', 'claimed_at' => 'datetime', 'sent_at' => 'datetime'];
    }
}
