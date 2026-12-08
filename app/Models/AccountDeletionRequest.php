<?php

namespace App\Models;

use App\Enums\AccountDeletionRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountDeletionRequest extends Model
{
    /** user_id, reviewed_by and status are never mass-assigned from input; the service sets them. */
    protected $fillable = ['user_id', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at', 'executed_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AccountDeletionRequestStatus::class,
            'reviewed_at' => 'datetime',
            'executed_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<AccountDeletionRequest>  $query
     * @return Builder<AccountDeletionRequest>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [AccountDeletionRequestStatus::Pending->value, AccountDeletionRequestStatus::Approved->value]);
    }
}
