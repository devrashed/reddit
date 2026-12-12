<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaddleWebhookEvent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'provider_event_id',
        'event_type',
        'occurred_at',
        'received_at',
        'processed_at',
        'status',
        'attempts',
        'next_attempt_at',
        'last_error',
        'payload',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
            'next_attempt_at' => 'datetime',
            'attempts' => 'integer',
            'payload' => 'encrypted:array',
        ];
    }
}
