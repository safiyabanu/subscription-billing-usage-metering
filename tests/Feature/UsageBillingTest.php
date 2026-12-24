<?php
namespace Tests\Feature;

use App\Jobs\GenerateSubscriptionInvoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UsageBillingTest extends TestCase
{
    use RefreshDatabase;

    private int $merchantId;
    private int $customerId;
    private int $planId;
    private int $subscriptionId;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now();

        $this->merchantId = DB::table('merchants')->insertGetId([
            'name' => 'Billing Test Merchant',
            'email' => 'billing-merchant@test.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->customerId = DB::table('customers')->insertGetId([
            'merchant_id' => $this->merchantId,
            'name' => 'Billing Test Customer',
            'email' => 'billing-customer@test.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->planId = DB::table('plans')->insertGetId([
            'merchant_id' => $this->merchantId,
            'name' => 'Billing Test Plan',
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
            'plan_id' => $this->planId,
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

    private function addUsage(int $quantity): void
    {
        DB::table('daily_usage_aggregates')->insert([
            'merchant_id' => $this->merchantId,
            'customer_id' => $this->customerId,
            'subscription_id' => $this->subscriptionId,
            'event_type' => 'api_call',
            'usage_date' => '2026-12-15',
            'total_quantity' => $quantity,
            'event_count' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function generateInvoice(bool $force = true): void
    {
        (new GenerateSubscriptionInvoice(
            $this->subscriptionId,
            $force
        ))->handle();
    }

    private function invoice()
    {
        return DB::table('invoices')
            ->where('subscription_id', $this->subscriptionId)
            ->first();
    }

    public function test_invoice_has_base_charge_when_usage_is_within_limit(): void
    {
        $this->addUsage(500);

        $this->generateInvoice();

        $invoice = $this->invoice();

        $this->assertNotNull($invoice);
        $this->assertEquals(1000, $invoice->base_amount);
        $this->assertEquals(0, $invoice->overage_amount);
        $this->assertEquals(0, $invoice->proration_amount);
        $this->assertEquals(1000, $invoice->total_amount);
    }

    public function test_invoice_calculates_overage_correctly(): void
    {
        // 1,200 usage - 1,000 included = 200 overage.
        // 200 x Rs. 2 = Rs. 400.
        $this->addUsage(1200);

        $this->generateInvoice();

        $invoice = $this->invoice();

        $this->assertNotNull($invoice);
        $this->assertEquals(1000, $invoice->base_amount);
        $this->assertEquals(400, $invoice->overage_amount);
        $this->assertEquals(1400, $invoice->total_amount);
    }

    public function test_usage_exactly_at_included_limit_has_no_overage(): void
    {
        $this->addUsage(1000);

        $this->generateInvoice();

        $invoice = $this->invoice();

        $this->assertNotNull($invoice);
        $this->assertEquals(0, $invoice->overage_amount);
        $this->assertEquals(1000, $invoice->total_amount);
    }

    
public function test_mid_cycle_subscription_start_is_prorated(): void
{
    DB::table('subscriptions')
        ->where('id', $this->subscriptionId)
        ->update([
            'started_at' => '2026-12-16 00:00:00',
        ]);

    $this->addUsage(400);

    $this->generateInvoice();

    $invoice = $this->invoice();

    $this->assertNotNull($invoice);

    // 16 active days out of 31 days.
    $this->assertEquals(516.13, (float) $invoice->base_amount);

    $this->assertEquals(0, (float) $invoice->overage_amount);

    $this->assertEquals(516.13, (float) $invoice->total_amount);
}


    public function test_plan_change_proration_is_added_to_invoice(): void
    {
        // Record a mid-cycle plan change with a Rs. 100 adjustment.
        DB::table('subscription_plan_changes')->insert([
            'subscription_id' => $this->subscriptionId,
            'old_plan_id' => $this->planId,
            'new_plan_id' => $this->planId,
            'effective_at' => '2026-12-16 00:00:00',
            'old_base_price' => 1000,
            'new_base_price' => 1200,
            'old_included_units' => 1000,
            'new_included_units' => 1200,
            'proration_amount' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->addUsage(1000);

        $this->generateInvoice();

        $invoice = $this->invoice();

        $this->assertNotNull($invoice);
        $this->assertEquals(1000, $invoice->base_amount);
        $this->assertEquals(100, $invoice->proration_amount);
        $this->assertEquals(1100, $invoice->total_amount);
    }

    public function test_duplicate_invoice_is_not_created_for_same_period(): void
    {
        $this->addUsage(500);

        $this->generateInvoice();
        $this->generateInvoice();

        $invoiceCount = DB::table('invoices')
            ->where('subscription_id', $this->subscriptionId)
            ->count();

        $this->assertEquals(1, $invoiceCount);
    }

    public function test_force_invoice_does_not_advance_billing_period(): void
    {
        $this->generateInvoice(true);

        $subscription = DB::table('subscriptions')
            ->where('id', $this->subscriptionId)
            ->first();

        $this->assertEquals(
            '2026-12-01 00:00:00',
            $subscription->current_period_start
        );

        $this->assertEquals(
            '2027-01-01 00:00:00',
            $subscription->current_period_end
        );
    }
}
