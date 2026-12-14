<?php

namespace App\Services\Subscriptions;

enum PaddleActivationResult: string
{
    case Activated = 'activated';
    case AlreadyCompleted = 'already_completed';
    case NotPaid = 'not_paid';
    case AwaitingEmail = 'awaiting_email_verification';
    case UserInactive = 'user_inactive';
    case Conflict = 'conflicting_subscription';
}
