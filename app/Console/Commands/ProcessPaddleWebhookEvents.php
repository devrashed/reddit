<?php

namespace App\Console\Commands;

use App\Services\Payments\Paddle\PaddleWebhookProcessor;
use App\Services\Subscriptions\PaddleActivationService;
use Illuminate\Console\Command;

class ProcessPaddleWebhookEvents extends Command
{
    protected $signature = 'paddle:process-webhooks {--limit=50 : Maximum events to process in this run}';

    protected $description = 'Process stored Paddle webhook events that are due and activate paid checkouts whose email is verified';

    public function handle(PaddleWebhookProcessor $processor, PaddleActivationService $activation): int
    {
        $processed = $processor->processDue(max(1, (int) $this->option('limit')));
        $activated = $activation->activateReadyCheckouts();

        $this->info("Processed {$processed} Paddle webhook event(s); activated {$activated} paid checkout(s).");

        return self::SUCCESS;
    }
}
