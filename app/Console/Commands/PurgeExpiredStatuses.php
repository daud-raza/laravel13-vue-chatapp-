<?php

namespace App\Console\Commands;

use App\Services\StatusService;
use Illuminate\Console\Command;

class PurgeExpiredStatuses extends Command
{
    protected $signature = 'statuses:purge-expired';

    protected $description = 'Delete statuses older than 24 hours and their media files';

    public function handle(StatusService $statusService): int
    {
        $count = $statusService->purgeExpired();
        $this->info("Purged {$count} expired status(es).");

        return self::SUCCESS;
    }
}
