<?php

namespace App\Services\Account;

use App\Enums\AccountDeletionRequestStatus as Status;
use App\Models\AccountDeletionRequest;
use App\Models\User;
use App\Notifications\AccountDeletionCompletedNotification;
use App\Notifications\AccountDeletionDecisionNotification;
use App\Notifications\AccountDeletionRequestedNotification;
use App\Notifications\AdminAccountDeletionRequestNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Request / cancel / approve / reject / execute. Approving never touches the member; execute() anonymises them.
 * Every transition re-reads the request under a row lock, so stale forms and concurrent admins lose cleanly.
 *
 * Retention policy (approved): the users row stays, so subscriptions keep their user relationship and history.
 * Personal data is removed. subscription_notifications holds no personal data and is left alone.
 */
class AccountDeletionService
{
    public function submit(User $user): AccountDeletionRequest
    {
        if ($user->isAdministrator()) {
            throw new AuthorizationException('Administrator accounts cannot request deletion.');
        }

        $request = DB::transaction(function () use ($user): AccountDeletionRequest {
            $locked = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if (AccountDeletionRequest::query()->where('user_id', $locked->getKey())->open()->exists()) {
                throw ValidationException::withMessages(['confirm' => 'You already have an open account deletion request.']);
            }

            return AccountDeletionRequest::query()->create([
                'user_id' => $locked->getKey(),
                'status' => Status::Pending,
            ]);
        });

        $request->setRelation('user', $user);
        $this->safely(fn () => $this->memberCanBeEmailed($user) && $user->notify(new AccountDeletionRequestedNotification));
        $this->alertAdmins($request);

        return $request;
    }

    public function cancel(AccountDeletionRequest $request, User $member): AccountDeletionRequest
    {
        return DB::transaction(function () use ($request, $member): AccountDeletionRequest {
            $locked = AccountDeletionRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if ($locked->user_id !== $member->getKey()) {
                throw new AuthorizationException('This request belongs to another member.');
            }

            $this->requirePending($locked, 'Only pending requests can be cancelled.');

            $locked->forceFill(['status' => Status::Cancelled])->save();

            return $locked;
        });
    }

    public function approve(AccountDeletionRequest $request, User $admin): AccountDeletionRequest
    {
        $result = $this->decide($request, $admin, Status::Approved, null, 'Only pending requests can be approved.');

        $this->notifyMember($result);

        return $result;
    }

    public function reject(AccountDeletionRequest $request, User $admin, string $reason): AccountDeletionRequest
    {
        $result = $this->decide($request, $admin, Status::Rejected, trim($reason), 'Only pending requests can be rejected.');

        $this->notifyMember($result);

        return $result;
    }

    /**
     * Anonymise the member of an APPROVED request. Admin only, one-shot (a completed request cannot run again).
     * The original email exists only in memory long enough to send the completion email after the commit.
     */
    public function execute(AccountDeletionRequest $request, User $admin): AccountDeletionRequest
    {
        if (! $admin->isAdministrator()) {
            throw new AuthorizationException('Administrator access is required.');
        }

        [$result, $originalEmail, $name, $exportFiles] = DB::transaction(function () use ($request): array {
            $locked = AccountDeletionRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if ($locked->status !== Status::Approved) {
                throw ValidationException::withMessages(['request' => 'Only approved requests can be executed.']);
            }

            $member = User::query()->lockForUpdate()->find($locked->user_id);

            if ($member === null || $member->isAdministrator()) {
                throw ValidationException::withMessages(['request' => 'This account cannot be anonymised.']);
            }

            $originalEmail = $member->email;
            $name = $member->name;

            DB::table('password_reset_tokens')->whereIn('email', array_filter([$originalEmail, $member->pending_email]))->delete();

            $member->forceFill([
                'name' => 'Deleted Member',
                'email' => 'deleted-'.$member->getKey().'@deleted.invalid',
                'password' => Str::random(64), // the model's "hashed" cast stores a hash of a value nobody knows
                'remember_token' => Str::random(60),
                'is_active' => false,
                'email_verified_at' => null,
                'pending_email' => null,
                'pending_email_token' => null,
                'pending_email_expires_at' => null,
            ])->save();

            DB::table(config('session.table', 'sessions'))->where('user_id', $member->getKey())->delete();

            $locked->forceFill(['status' => Status::Completed, 'executed_at' => now()])->save();

            // Invalidate data exports in the same transaction (rows only); files are deleted after the commit.
            $exportFiles = app(MemberDataExportService::class)->invalidateForMember($member->getKey());

            return [$locked, $originalEmail, $name, $exportFiles];
        });

        // Filesystem work is not transactional, so it only happens after the commit. Leftovers are removed by
        // the member-exports:cleanup command (their rows are already expired or failed).
        app(MemberDataExportService::class)->deleteFiles($exportFiles);

        // Only reached after a successful commit. A mail failure cannot undo the anonymisation.
        $this->safely(fn () => Notification::route('mail', $originalEmail)->notify(new AccountDeletionCompletedNotification($name)));

        return $result;
    }

    private function decide(AccountDeletionRequest $request, User $admin, Status $to, ?string $reason, string $message): AccountDeletionRequest
    {
        if (! $admin->isAdministrator()) {
            throw new AuthorizationException('Administrator access is required.');
        }

        return DB::transaction(function () use ($request, $admin, $to, $reason, $message): AccountDeletionRequest {
            $locked = AccountDeletionRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            $this->requirePending($locked, $message);

            $locked->forceFill([
                'status' => $to,
                'rejection_reason' => $reason,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ])->save();

            return $locked;
        });
    }

    private function requirePending(AccountDeletionRequest $request, string $message): void
    {
        if ($request->status !== Status::Pending) {
            throw ValidationException::withMessages(['request' => $message]);
        }
    }

    private function alertAdmins(AccountDeletionRequest $request): void
    {
        $admins = User::query()->role('admin')->where('is_active', true)->get()
            ->filter(fn (User $user): bool => $user->isAdministrator());

        foreach ($admins as $admin) {
            $this->safely(fn () => $admin->notify(new AdminAccountDeletionRequestNotification($request)));
        }
    }

    private function notifyMember(AccountDeletionRequest $request): void
    {
        $member = $request->user;

        if ($member !== null && $this->memberCanBeEmailed($member)) {
            $this->safely(fn () => $member->notify(new AccountDeletionDecisionNotification($request)));
        }
    }

    private function memberCanBeEmailed(User $member): bool
    {
        return $member->is_active;
    }

    /**
     * Mail problems never undo or block the request. Only the exception class is logged.
     */
    private function safely(callable $send): void
    {
        try {
            $send();
        } catch (Throwable $exception) {
            Log::warning('Account deletion notification failed.', ['exception' => $exception::class]);
        }
    }
}
