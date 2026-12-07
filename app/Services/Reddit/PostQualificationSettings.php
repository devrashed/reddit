<?php

namespace App\Services\Reddit;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostQualificationSettings
{
    public const GROUP = 'qualification';

    public const KEY_MIN_UPVOTES = 'qualification.min_upvotes';

    public const KEY_MIN_COMMENTS = 'qualification.min_comments';

    /**
     * Read the latest persisted qualification thresholds.
     *
     * @return array<string, int>
     */
    public function all(): array
    {
        $stored = $this->stored();
        $settings = [];

        foreach ([self::KEY_MIN_UPVOTES, self::KEY_MIN_COMMENTS] as $key) {
            if (! array_key_exists($key, $stored)) {
                throw new RuntimeException(
                    "Post qualification setting [{$key}] is missing. Run migrations or save the settings."
                );
            }

            $settings[$key] = max(0, (int) $stored[$key]);
        }

        return $settings;
    }

    public function minUpvotes(): int
    {
        return $this->all()[self::KEY_MIN_UPVOTES];
    }

    public function minComments(): int
    {
        return $this->all()[self::KEY_MIN_COMMENTS];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data): void
    {
        $rows = [
            self::KEY_MIN_UPVOTES => (string) $data['qualification_min_upvotes'],
            self::KEY_MIN_COMMENTS => (string) $data['qualification_min_comments'],
        ];

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $key => $value) {
                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['group' => self::GROUP, 'value' => $value, 'type' => 'integer']
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    private function stored(): array
    {
        return Setting::query()
            ->where('group', self::GROUP)
            ->pluck('value', 'key')
            ->all();
    }
}
