<?php

namespace App\Console\Commands;

use App\Services\StoreLifecycle;
use Illuminate\Console\Command;

class StoresMaintenance extends Command
{
    protected $signature = 'stores:maintenance';

    protected $description = 'Send trial reminders, pause finished trials and remove data kept for 30 days';

    public function handle(): int
    {
        $r = StoreLifecycle::maintenance();
        $this->info("Reminded {$r['reminded']}, paused {$r['paused']}, purged {$r['purged']}.");

        return self::SUCCESS;
    }
}
