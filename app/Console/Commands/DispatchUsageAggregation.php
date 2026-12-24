<?php
namespace App\Console\Commands;

use App\Jobs\AggregateUsageEvents;
use Illuminate\Console\Command;

class DispatchUsageAggregation extends Command
{
    protected $signature = 'usage:aggregate';

    protected $description = 'Dispatch the daily usage aggregation job';

    public function handle(): int
    {
        AggregateUsageEvents::dispatch();

        $this->info('Usage aggregation job dispatched successfully.');

        return self::SUCCESS;
    }
}
