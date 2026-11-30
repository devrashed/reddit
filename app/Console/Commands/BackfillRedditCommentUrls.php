<?php

namespace App\Console\Commands;

use App\Services\Reddit\RedditCommentUrlBackfillService;
use Illuminate\Console\Command;

class BackfillRedditCommentUrls extends Command
{
    protected $signature = 'reddit:backfill-comment-urls
                            {--chunk=500 : Number of posts processed per batch}';

    protected $description = 'Generate missing comment URLs for existing Reddit posts';

    public function handle(RedditCommentUrlBackfillService $backfill): int
    {
        $result = $backfill->run((int) $this->option('chunk'));

        $this->info("Scanned {$result['scanned']} post(s); updated {$result['updated']} comment URL(s).");

        return self::SUCCESS;
    }
}
