<?php

namespace App\Enums;

enum AccountDeletionRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Completed = 'completed'; // the member was anonymised (see AccountDeletionService::execute)
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'badge-soft-warning',
            self::Approved => 'badge-soft-info',
            self::Rejected => 'badge-soft-danger',
            self::Completed => 'badge-soft-success',
            self::Cancelled => 'badge-soft-secondary',
        };
    }

    /** A pending or approved request blocks a new one. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Approved], true);
    }
}
