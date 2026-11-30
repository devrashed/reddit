<?php

use App\Services\Reddit\CommentCollectionSettings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

try {
    $commentSettings = app(CommentCollectionSettings::class);
    $automaticCommentsEnabled = $commentSettings->enabled();
    $commentCollectionCron = $commentSettings->cronExpression();
} catch (Throwable) {
    $automaticCommentsEnabled = false;
    $commentCollectionCron = null;
}

if ($automaticCommentsEnabled && $commentCollectionCron !== null) {
    Schedule::command('reddit:collect-comments --scheduled')
        ->cron($commentCollectionCron)
        ->withoutOverlapping()
        ->when(fn (): bool => filled(config('comments.reddit_oauth.client_id'))
            && filled(config('comments.reddit_oauth.client_secret')));
}
