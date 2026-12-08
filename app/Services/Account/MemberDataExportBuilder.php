<?php

namespace App\Services\Account;

use App\Models\AccountDeletionRequest;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Builds the export document from an explicit allow-list. Never uses toArray(), so a column added later
 * cannot leak. Excluded on purpose: password, remember_token, pending_email_token, sessions (IP/device),
 * usertype, subscriptions.activated_by / admin_note, deletion request reviewer.
 */
class MemberDataExportBuilder
{
    public const VERSION = '1.0';

    /**
     * @return array<string, mixed>
     */
    public function build(User $user): array
    {
        return [
            'export' => [
                'format' => 'json',
                'version' => self::VERSION,
                'generated_at' => now()->toIso8601String(),
                'member_id' => $user->getKey(),
            ],
            'account' => [
                'id' => $user->getKey(),
                'name' => $user->name,
                'email' => $user->email,
                'pending_email' => $user->pending_email,
                'is_active' => (bool) $user->is_active,
                'email_verified_at' => $this->date($user->email_verified_at),
                'created_at' => $this->date($user->created_at),
                'updated_at' => $this->date($user->updated_at),
            ],
            'subscriptions' => Subscription::query()
                ->where('user_id', $user->getKey())->with('package')->orderBy('id')->get()
                ->map(fn (Subscription $s): array => [
                    'id' => $s->getKey(),
                    'status' => $s->status->value,
                    'package' => $s->package === null ? null : [
                        'name' => $s->package->name,
                        'price' => $s->package->price,
                        'billing_type' => $s->package->billing_type,
                        'duration_days' => $s->package->duration_days,
                    ],
                    'starts_at' => $this->date($s->starts_at),
                    'expires_at' => $this->date($s->expires_at),
                    'activated_at' => $this->date($s->activated_at),
                    'created_at' => $this->date($s->created_at),
                ])->all(),
            'account_deletion_requests' => AccountDeletionRequest::query()
                ->where('user_id', $user->getKey())->orderBy('id')->get()
                ->map(fn (AccountDeletionRequest $r): array => [
                    'id' => $r->getKey(),
                    'status' => $r->status->value,
                    'requested_at' => $this->date($r->created_at),
                    'reviewed_at' => $this->date($r->reviewed_at),
                    'rejection_reason' => $r->rejection_reason,
                    'executed_at' => $this->date($r->executed_at),
                ])->all(),
        ];
    }

    private function date(?CarbonInterface $date): ?string
    {
        return $date?->toIso8601String();
    }
}
