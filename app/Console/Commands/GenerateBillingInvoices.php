<?php
namespace App\Console\Commands;

use App\Jobs\AggregateUsageEvents;
use App\Jobs\GenerateSubscriptionInvoice;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;

class GenerateBillingInvoices extends Command
{
    protected $signature = 'billing:generate-invoices
                            {--subscription= : Specific subscription ID}
                            {--force : Generate before period end for demo testing}';

    protected $description = 'Aggregate usage and generate subscription invoices';

    public function handle(): int
    {
        $query = Subscription::query()
            ->where('status', 'active');

        // Select a specific subscription if provided.
        if ($this->option('subscription')) {
            $query->where('id', $this->option('subscription'));
        }

        // Without --force, only subscriptions whose period has ended
        // are eligible for invoice generation.
        if (!$this->option('force')) {
            $query->where('current_period_end', '<=', now());
        }

        $subscriptions = $query->get();

        if ($subscriptions->isEmpty()) {
            $this->info('No subscriptions are due for invoicing.');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');

        // First aggregate pending usage events.
        // Then generate invoices sequentially.
        $jobs = [
            new AggregateUsageEvents(),
        ];

        foreach ($subscriptions as $subscription) {
            $jobs[] = new GenerateSubscriptionInvoice(
                $subscription->id,
                $force
            );
        }

        Bus::chain($jobs)->dispatch();

        $this->info(
            'Usage aggregation and invoice generation jobs dispatched.'
        );

        $this->info(
            'Subscriptions selected: ' . $subscriptions->count()
        );

        $this->info(
            'Force mode: ' . ($force ? 'Enabled' : 'Disabled')
        );

        return self::SUCCESS;
    }
}
