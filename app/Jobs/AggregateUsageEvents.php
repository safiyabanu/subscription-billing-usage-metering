<?php
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class AggregateUsageEvents implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    private const CHUNK_SIZE = 500;

    public function handle(): void
    {
        while (true) {

            $processedCount = DB::transaction(function () {

                // Fetch only events that have not yet been aggregated.
                // Lock them so another worker cannot process the same rows
                // concurrently while this transaction is running.
                $events = DB::table('usage_events')
                    ->whereNull('aggregated_at')
                    ->orderBy('id')
                    ->limit(self::CHUNK_SIZE)
                    ->lockForUpdate()
                    ->get();

                if ($events->isEmpty()) {
                    return 0;
                }

                // Group events by subscription, date and event type.
                $groups = $events->groupBy(function ($event) {
                    return $event->subscription_id . '|' .
                        $event->usage_date . '|' .
                        $event->event_type;
                });

                foreach ($groups as $group) {

                    $firstEvent = $group->first();

                    $totalQuantity = $group->sum('quantity');

                    $eventCount = $group->count();

                    // Lock an existing aggregate row if present.
                    $aggregate = DB::table('daily_usage_aggregates')
                        ->where('subscription_id', $firstEvent->subscription_id)
                        ->where('usage_date', $firstEvent->usage_date)
                        ->where('event_type', $firstEvent->event_type)
                        ->lockForUpdate()
                        ->first();

                    if ($aggregate) {

                        // Add this batch's totals to the existing aggregate.
                        DB::table('daily_usage_aggregates')
                            ->where('id', $aggregate->id)
                            ->update([
                                'total_quantity' =>
                                    $aggregate->total_quantity + $totalQuantity,

                                'event_count' =>
                                    $aggregate->event_count + $eventCount,

                                'updated_at' => now(),
                            ]);

                    } else {

                        // Create the aggregate row for the first batch.
                        DB::table('daily_usage_aggregates')->insert([
                            'merchant_id' => $firstEvent->merchant_id,
                            'customer_id' => $firstEvent->customer_id,
                            'subscription_id' => $firstEvent->subscription_id,
                            'event_type' => $firstEvent->event_type,
                            'usage_date' => $firstEvent->usage_date,
                            'total_quantity' => $totalQuantity,
                            'event_count' => $eventCount,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Mark these events as processed in the SAME transaction.
                // If anything fails, both aggregation and marking roll back.
                DB::table('usage_events')
                    ->whereIn('id', $events->pluck('id'))
                    ->update([
                        'aggregated_at' => now(),
                    ]);

                return $events->count();
            });

            // No more pending events.
            if ($processedCount === 0) {
                break;
            }
        }
    }
}
