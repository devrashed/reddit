<?php

namespace App\Services\Rbac;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AdminAuditLogger
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(User $actor, string $action, Model $subject, array $metadata = []): AdminAuditLog
    {
        $request = request();
        $userAgent = $request?->userAgent();

        return AdminAuditLog::query()->create([
            'actor_id' => $actor->getKey(),
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'metadata' => $metadata,
            'ip_address' => $request?->ip(),
            'user_agent' => $userAgent !== null ? Str::limit($userAgent, 1000, '') : null,
            'created_at' => now(),
        ]);
    }
}
