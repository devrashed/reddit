<?php

namespace App\Enums;

enum CommentCollectionStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Partial = 'partial';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Processing => 'Processing',
            self::Completed => 'Completed',
            self::Partial => 'Partial',
            self::Failed => 'Failed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'badge-soft-secondary',
            self::Processing => 'badge-soft-info',
            self::Completed => 'badge-soft-success',
            self::Partial => 'badge-soft-warning',
            self::Failed => 'badge-soft-danger',
        };
    }
}
