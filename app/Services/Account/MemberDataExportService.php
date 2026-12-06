<?php

namespace App\Services\Account;

use App\Enums\MemberDataExportStatus as Status;
use App\Models\MemberDataExport;
use App\Models\User;
use App\Notifications\MemberDataExportFailedNotification;
use App\Notifications\MemberDataExportReadyNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Member data export. Generated synchronously (small data, no queue worker on shared hosting) into a PRIVATE
 * disk under a random name. The row is only "completed" after the file is fully written, and only if the
 * export was not invalidated meanwhile (e.g. by account anonymisation).
 */
class MemberDataExportService
{
    public const DIRECTORY = 'member-exports';

    public function __construct(private MemberDataExportBuilder $builder) {}

    /**
     * Create and process an export for the member. Returns the export (completed or failed).
     */
    public function request(User $member): MemberDataExport
    {
        if ($member->isAdministrator()) {
            throw new AuthorizationException('Administrator accounts cannot export member data.');
        }

        $export = DB::transaction(function () use ($member): MemberDataExport {
            $locked = User::query()->lockForUpdate()->findOrFail($member->getKey());

            if (! $locked->is_active) {
                throw ValidationException::withMessages(['current_password' => 'This account cannot request an export.']);
            }

            $busy = MemberDataExport::query()->where('user_id', $locked->getKey())
                ->whereIn('status', [Status::Pending->value, Status::Processing->value])->exists();

            if ($busy) {
                throw ValidationException::withMessages(['current_password' => 'An export is already being prepared.']);
            }

            $available = MemberDataExport::query()->where('user_id', $locked->getKey())
                ->where('status', Status::Completed->value)->where('expires_at', '>', now())->exists();

            if ($available) {
                throw ValidationException::withMessages(['current_password' => 'You already have an export ready to download. Download it or wait until it expires.']);
            }

            return MemberDataExport::query()->create(['user_id' => $locked->getKey(), 'status' => Status::Pending]);
        });

        return $this->process($export);
    }

    /**
     * Pending -> processing -> completed/failed. Safe to call twice: only a pending export is picked up.
     */
    public function process(MemberDataExport $export): MemberDataExport
    {
        $claimed = DB::transaction(function () use ($export): bool {
            $locked = MemberDataExport::query()->lockForUpdate()->find($export->getKey());

            if ($locked === null || $locked->status !== Status::Pending) {
                return false;
            }

            $locked->forceFill(['status' => Status::Processing])->save();

            return true;
        });

        if (! $claimed) {
            return $export->refresh();
        }

        $path = null;

        try {
            $member = User::query()->findOrFail($export->user_id);
            $json = json_encode($this->builder->build($member), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            $path = self::DIRECTORY.'/'.Str::random(48).'.json';

            if (! $this->disk()->put($path, $json)) {
                throw new RuntimeException('write failed');
            }

            $completed = DB::transaction(function () use ($export, $path): bool {
                // Same lock order as account anonymisation: user first, then the export.
                $member = User::query()->lockForUpdate()->find($export->user_id);
                $locked = MemberDataExport::query()->lockForUpdate()->find($export->getKey());

                if ($member === null || ! $member->is_active || $locked === null || $locked->status !== Status::Processing) {
                    return false;   // invalidated while generating: the file must not survive
                }

                $locked->forceFill([
                    'status' => Status::Completed,
                    'file_path' => $path,
                    'completed_at' => now(),
                    'expires_at' => now()->addHours(max(1, (int) config('privacy.export_expiry_hours'))),
                ])->save();

                return true;
            });

            if (! $completed) {
                $this->deleteFile($path);

                return $export->refresh();
            }
        } catch (Throwable $exception) {
            if ($path !== null) {
                $this->deleteFile($path);
            }

            // Log the class only: the message could contain personal data or paths.
            Log::warning('Member data export failed.', ['export_id' => $export->getKey(), 'exception' => $exception::class]);

            MemberDataExport::query()->whereKey($export->getKey())->where('status', Status::Processing->value)
                ->update(['status' => Status::Failed->value, 'failure_reason' => 'generation_failed', 'updated_at' => now()]);

            $this->notify($export->refresh(), new MemberDataExportFailedNotification);

            return $export->refresh();
        }

        $export->refresh();
        $this->notify($export, new MemberDataExportReadyNotification($export));

        return $export;
    }

    /**
     * Invalidate every export of a member (used when the account is anonymised). Call INSIDE the caller's
     * transaction; it only changes rows. Files are removed afterwards by deleteFiles() / the cleanup command.
     *
     * @return list<string> file paths to delete after the transaction commits
     */
    public function invalidateForMember(int $userId): array
    {
        $paths = MemberDataExport::query()->where('user_id', $userId)->whereNotNull('file_path')->pluck('file_path')->all();

        MemberDataExport::query()->where('user_id', $userId)->where('status', Status::Completed->value)
            ->update(['status' => Status::Expired->value, 'expires_at' => now(), 'updated_at' => now()]);
        MemberDataExport::query()->where('user_id', $userId)->whereIn('status', [Status::Pending->value, Status::Processing->value])
            ->update(['status' => Status::Failed->value, 'failure_reason' => 'account_anonymised', 'updated_at' => now()]);

        return $paths;
    }

    /**
     * Delete files after the invalidating transaction committed, then forget the path.
     *
     * @param  list<string>  $paths
     */
    public function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if ($this->deleteFile($path)) {
                MemberDataExport::query()->where('file_path', $path)->update(['file_path' => null]);
            }
        }
    }

    /**
     * Expire late exports, remove files of expired/failed exports, fail crashed ones.
     *
     * @return array{expired: int, files: int, stale: int}
     */
    public function cleanup(): array
    {
        $stale = MemberDataExport::query()
            ->whereIn('status', [Status::Pending->value, Status::Processing->value])
            ->where('updated_at', '<', now()->subMinutes((int) config('privacy.export_stale_minutes')))
            ->update(['status' => Status::Failed->value, 'failure_reason' => 'stale', 'updated_at' => now()]);

        $expired = MemberDataExport::query()->where('status', Status::Completed->value)
            ->where('expires_at', '<=', now())->update(['status' => Status::Expired->value, 'updated_at' => now()]);

        $files = 0;

        MemberDataExport::query()->whereIn('status', [Status::Expired->value, Status::Failed->value])
            ->whereNotNull('file_path')->each(function (MemberDataExport $export) use (&$files): void {
                if ($this->deleteFile($export->file_path)) {
                    $export->forceFill(['file_path' => null])->save();
                    $files++;
                }
            });

        return ['expired' => $expired, 'files' => $files, 'stale' => $stale];
    }

    /**
     * Path of a downloadable export, or null. The path always comes from the database, but it is still
     * checked to be a plain file directly inside the export directory.
     */
    public function downloadablePath(MemberDataExport $export): ?string
    {
        if (! $export->isDownloadable()) {
            return null;
        }

        $path = $export->file_path;

        if (! preg_match('#^'.self::DIRECTORY.'/[A-Za-z0-9]{48}\.json$#', $path) || ! $this->disk()->exists($path)) {
            return null;
        }

        return $path;
    }

    public function disk(): Filesystem
    {
        return Storage::disk(config('privacy.export_disk', 'local'));
    }

    private function deleteFile(string $path): bool
    {
        try {
            $disk = $this->disk();

            return ! $disk->exists($path) || $disk->delete($path);
        } catch (Throwable $exception) {
            Log::warning('Could not delete an export file.', ['exception' => $exception::class]);

            return false;
        }
    }

    private function notify(MemberDataExport $export, object $notification): void
    {
        try {
            $member = User::query()->find($export->user_id);

            if ($member !== null && $member->is_active) {
                $member->notify($notification);
            }
        } catch (Throwable $exception) {
            Log::warning('Export notification failed.', ['exception' => $exception::class]);
        }
    }
}
