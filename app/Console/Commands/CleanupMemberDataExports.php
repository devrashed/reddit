<?php

namespace App\Console\Commands;

use App\Services\Account\MemberDataExportService;
use Illuminate\Console\Command;

class CleanupMemberDataExports extends Command
{
    protected $signature = 'member-exports:cleanup';

    protected $description = 'Expire member data exports and delete expired or failed export files';

    public function handle(MemberDataExportService $service): int
    {
        $result = $service->cleanup();

        $this->info("{$result['expired']} export(s) expired, {$result['files']} file(s) deleted, {$result['stale']} stale export(s) failed.");

        return self::SUCCESS;
    }
}
