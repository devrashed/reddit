<?php

namespace App\Services\Account;

use App\Models\User;
use App\Notifications\EmailChangeCompletedNotification;
use App\Notifications\EmailChangeVerificationNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Verified email change. users.email stays the account email until the new address is confirmed.
 * Only a SHA-256 hash of the single-use token is stored; a newer request overwrites it, which
 * invalidates any earlier link.
 */
class EmailChangeService
{
    public const LINK_MINUTES = 60;

    public const CONFIRMED = 'confirmed';

    public const INVALID = 'invalid';

    public const EXPIRED = 'expired';

    public const TAKEN = 'taken';

    /**
     * Store the pending address and send the verification link.
     *
     * @return bool whether the verification email was handed to the mailer
     */
    public function request(User $user, string $newEmail): bool
    {
        $token = $this->startPendingChange($user, $newEmail);

        return $this->sendVerification($user, $newEmail, $token);
    }

    /**
     * Issue a fresh link for the existing pending address (old link stops working).
     */
    public function resend(User $user): bool
    {
        if ($user->pending_email === null) {
            return false;
        }

        $token = $this->startPendingChange($user, $user->pending_email);

        return $this->sendVerification($user, $user->pending_email, $token);
    }

    public function confirm(User $user, string $token): string
    {
        $outcome = self::INVALID;

        try {
            DB::transaction(function () use ($user, $token, &$outcome): void {
                $locked = User::query()->lockForUpdate()->find($user->getKey());

                if ($locked === null
                    || $locked->pending_email === null
                    || $locked->pending_email_token === null
                    || ! hash_equals($locked->pending_email_token, hash('sha256', $token))) {
                    return;
                }

                if ($locked->pending_email_expires_at === null || $locked->pending_email_expires_at->isPast()) {
                    $outcome = self::EXPIRED;

                    return;
                }

                $newEmail = $locked->pending_email;

                if (User::query()->where('email', $newEmail)->whereKeyNot($locked->getKey())->exists()) {
                    $locked->forceFill($this->clearedPending())->save();
                    $outcome = self::TAKEN;

                    return;
                }

                $oldEmail = $locked->email;
                $wasUnverified = ! $locked->hasVerifiedEmail();

                $locked->forceFill(['email' => $newEmail, 'email_verified_at' => now()] + $this->clearedPending())->save();

                $outcome = self::CONFIRMED;
                $user->setRawAttributes($locked->getAttributes(), true);

                DB::afterCommit(fn () => $this->notifyOldAddress($oldEmail, $newEmail, $locked->name));

                if ($wasUnverified) {
                    // Confirming the new address verifies the account like the emailed link does, so the same
                    // listeners (e.g. activating an already-paid checkout) must run.
                    DB::afterCommit(fn () => event(new Verified($locked)));
                }
            });
        } catch (QueryException $exception) {
            // The unique index on users.email lost a race against another account.
            Log::warning('Email change hit a unique constraint.', ['user_id' => $user->getKey()]);
            $this->discardPending($user);

            return self::TAKEN;
        }

        return $outcome;
    }

    private function startPendingChange(User $user, string $newEmail): string
    {
        $token = Str::random(64);

        $user->forceFill([
            'pending_email' => $newEmail,
            'pending_email_token' => hash('sha256', $token),
            'pending_email_expires_at' => now()->addMinutes(self::LINK_MINUTES),
        ])->save();

        return $token;
    }

    private function discardPending(User $user): void
    {
        User::query()->whereKey($user->getKey())->update($this->clearedPending());
        $user->refresh();
    }

    /**
     * @return array<string, null>
     */
    private function clearedPending(): array
    {
        return ['pending_email' => null, 'pending_email_token' => null, 'pending_email_expires_at' => null];
    }

    private function sendVerification(User $user, string $newEmail, string $token): bool
    {
        return $this->safely('verification', $user, fn () => Notification::route('mail', $newEmail)
            ->notify(new EmailChangeVerificationNotification($user->name, $token)));
    }

    private function notifyOldAddress(string $oldEmail, string $newEmail, string $name): void
    {
        $this->safely('completed', null, fn () => Notification::route('mail', $oldEmail)
            ->notify(new EmailChangeCompletedNotification($name, $newEmail)));
    }

    private function safely(string $type, ?User $user, callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (Throwable $exception) {
            // Never log the exception message: it may contain addresses or the verification URL.
            Log::warning('Email change notification failed.', [
                'type' => $type,
                'user_id' => $user?->getKey(),
                'exception' => $exception::class,
            ]);

            return false;
        }
    }
}
