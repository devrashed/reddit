<?php

namespace App\Models;

use App\Enums\MemberDataExportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberDataExport extends Model
{
    /** Never mass-assigned from input; the service sets every field. */
    protected $fillable = ['user_id', 'status', 'file_path', 'completed_at', 'expires_at', 'failure_reason'];

    protected $hidden = ['file_path'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MemberDataExportStatus::class,
            'completed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDownloadable(): bool
    {
        return $this->status === MemberDataExportStatus::Completed
            && $this->file_path !== null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }
}
