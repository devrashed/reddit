<?php

namespace App\Services\Reddit;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CommentCollectionSettings
{
    public const GROUP = 'comments';

    public const KEY_AUTO_ENABLED = 'comments.auto_enabled';

    public const KEY_INTERVAL_MINUTES = 'comments.check_interval_minutes';

    public const KEY_WAIT_MINUTES = 'comments.wait_minutes';

    /**
     * @var array<int, string>
     */
    public const INTERVAL_OPTIONS = [
        1 => 'Every 1 minute',
        5 => 'Every 5 minutes',
        10 => 'Every 10 minutes',
        15 => 'Every 15 minutes',
        30 => 'Every 30 minutes',
        60 => 'Every 1 hour',
        120 => 'Every 2 hours',
        360 => 'Every 6 hours',
    ];

    /**
     * @var array<int, string>
     */
    public const WAIT_OPTIONS = [
        0 => 'Immediately',
        15 => '15 minutes',
        30 => '30 minutes',
        60 => '1 hour',
        120 => '2 hours',
        360 => '6 hours',
        720 => '12 hours',
        1440 => '24 hours',
    ];

    /**
     * @return array<string, bool|int>
     */
    public function all(): array
    {
        $stored = Setting::query()
            ->where('group', self::GROUP)
            ->pluck('value', 'key')
            ->all();

        foreach ([self::KEY_AUTO_ENABLED, self::KEY_INTERVAL_MINUTES, self::KEY_WAIT_MINUTES] as $key) {
            if (! array_key_exists($key, $stored)) {
                throw new RuntimeException(
                    "Comment collection setting [{$key}] is missing. Run migrations or save the settings."
                );
            }
        }

        return [
            self::KEY_AUTO_ENABLED => (bool) (int) $stored[self::KEY_AUTO_ENABLED],
            self::KEY_INTERVAL_MINUTES => max(1, (int) $stored[self::KEY_INTERVAL_MINUTES]),
            self::KEY_WAIT_MINUTES => max(0, (int) $stored[self::KEY_WAIT_MINUTES]),
        ];
    }

    public function enabled(): bool
    {
        return $this->all()[self::KEY_AUTO_ENABLED];
    }

    public function intervalMinutes(): int
    {
        return $this->all()[self::KEY_INTERVAL_MINUTES];
    }

    public function waitMinutes(): int
    {
        return $this->all()[self::KEY_WAIT_MINUTES];
    }

    public function cronExpression(): string
    {
        $minutes = $this->intervalMinutes();

        return match (true) {
            $minutes === 1 => '* * * * *',
            $minutes < 60 => '*/'.$minutes.' * * * *',
            $minutes === 60 => '0 * * * *',
            $minutes % 60 === 0 => '0 */'.intdiv($minutes, 60).' * * *',
            default => '0 * * * *',
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data): void
    {
        $rows = [
            [self::KEY_AUTO_ENABLED, (string) $data['comments_auto_enabled'], 'boolean'],
            [self::KEY_INTERVAL_MINUTES, (string) $data['comments_check_interval_minutes'], 'integer'],
            [self::KEY_WAIT_MINUTES, (string) $data['comments_wait_minutes'], 'integer'],
        ];

        DB::transaction(function () use ($rows): void {
            foreach ($rows as [$key, $value, $type]) {
                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['group' => self::GROUP, 'value' => $value, 'type' => $type]
                );
            }
        });
    }
}
