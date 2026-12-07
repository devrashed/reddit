<?php

namespace App\Enums;

enum MemberDataExportStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
    case Expired = 'expired';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending, self::Processing => 'badge-soft-warning',
            self::Completed => 'badge-soft-success',
            self::Failed => 'badge-soft-danger',
            self::Expired => 'badge-soft-secondary',
        };
    }
}
