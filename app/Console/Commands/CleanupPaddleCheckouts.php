<?php

namespace App\Console\Commands;

use App\Services\Payments\Paddle\PaddleCheckoutService;
use Illuminate\Console\Command;

class CleanupPaddleCheckouts extends Command
{
    protected $signature = 'paddle:cleanup-checkouts';

    protected $description = 'Expire abandoned Paddle checkout sessions without deleting history';

    public function handle(PaddleCheckoutService $checkoutService): int
    {
        $expired = $checkoutService->expireAbandonedCheckouts();

        $this->info("Expired {$expired} abandoned Paddle checkout(s).");

        return self::SUCCESS;
    }
}
