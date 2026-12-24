<?php
namespace Tests\Feature;

use App\Jobs\AggregateUsageEvents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AggregateUsageEventsTest extends TestCase
{
    use RefreshDatabase;

    private int $merchantId;
    private int $customerId;
    private int $subscriptionId;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now();

        $this->merchantId = DB::table('merchants')->insertGetId([
            'name' => 'Test Merchant',
            'email' => 'merchant@test.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->customerId = DB::table('customers')->insertGetId([
            'merchant_id' => $this->merchantId,
            'name' => 'Test Customer',
            'email' => 'customer@test.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $planId = DB::table('plans')->insertGetId([
            'merchant_id' => $this->merchantId,
            'name' => 'Test Plan',
            'base_price' => 1000,
            'billing_cycle' => 'monthly',
            'included_units' => 1000,
            'overage_rate' => 2,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->subscriptionId = DB::table('subscriptions')->insertGetId([
            'merchant_id' => $this->merchantId,
            'customer_id' => $this->customerId,
            'plan_id' => $planId,
            'status' => 'active',
            'started_at' => '2026-12-01 00:00:00',
            'current_period_start' => '2026-12-01 00:00:00',
            'current_period_end' => '2027-01-01 00:00:00',
            'cancelled_at' => null,
            'base_price' => 1000,
            'billing_cycle' => 'monthly',
            'included_units' => 1000,
            'overage_rate' => 2,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function createUsageEvent(
        string $key,
        int $quantity,
        string $eventType = 'api_call'
    ): void {
        DB::table('usage_events')->insert([
            'merchant_id' => $this->merchantId,
            'customer_id' => $this->customerId,
            'subscription_id' => $this->subscriptionId,
            'idempotency_key' => $key,
            'event_type' => $eventType,
            'quantity' => $quantity,
            'usage_date' => '2026-12-15',
            'occurred_at' => '2026-12-15 10:00:00',
            'metadata' => json_encode([]),
            'aggregated_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_multiple_usage_events_are_aggregated_correctly(): void
    {
        $this->createUsageEvent('event-001', 100);
        $this->createUsageEvent('event-002', 200);
        $this->createUsageEvent('event-003', 300);

        (new AggregateUsageEvents())->handle();

        $aggregate = DB::table('daily_usage_aggregates')
            ->where('subscription_id', $this->subscriptionId)
            ->where('usage_date', '2026-12-15')
            ->where('event_type', 'api_call')
            ->first();

        $this->assertNotNull($aggregate);
        $this->assertEquals(600, $aggregate->total_quantity);
        $this->assertEquals(3, $aggregate->event_count);
    }

    public function test_aggregation_does_not_count_events_twice(): void
    {
        $this->createUsageEvent('event-004', 100);
        $this->createUsageEvent('event-005', 200);

        $job = new AggregateUsageEvents();

        $job->handle();
        $job->handle();

        $aggregate = DB::table('daily_usage_aggregates')
            ->where('subscription_id', $this->subscriptionId)
            ->where('usage_date', '2026-12-15')
            ->where('event_type', 'api_call')
            ->first();

        $this->assertNotNull($aggregate);
        $this->assertEquals(300, $aggregate->total_quantity);
        $this->assertEquals(2, $aggregate->event_count);

        $pendingEvents = DB::table('usage_events')
            ->where('subscription_id', $this->subscriptionId)
            ->whereNull('aggregated_at')
            ->count();

        $this->assertEquals(0, $pendingEvents);
    }
}
