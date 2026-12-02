<?php

use App\Contracts\RedditCommentProvider;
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
    $commentProviderConfigured = app(RedditCommentProvider::class)->isConfigured();
} catch (Throwable) {
    $automaticCommentsEnabled = false;
    $commentCollectionCron = null;
    $commentProviderConfigured = false;
}

if ($automaticCommentsEnabled && $commentCollectionCron !== null && $commentProviderConfigured) {
    Schedule::command('reddit:collect-comments --scheduled')
        ->cron($commentCollectionCron)
        ->withoutOverlapping();
}
