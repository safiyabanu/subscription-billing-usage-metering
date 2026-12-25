<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoUsageDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            $merchant = DB::table('merchants')
                ->where('email', 'admin@abc.com')
                ->first();

            if (!$merchant) {
                throw new RuntimeException('ABC merchant not found.');
            }

            $customers = [
                'john@example.com' => [
                    'name' => 'John',
                    'november' => [500, 500],
                    'december' => [600, 600],
                ],
                'mary@example.com' => [
                    'name' => 'Mary',
                    'november' => [600, 600],
                    'december' => [900, 900],
                ],
                'david@example.com' => [
                    'name' => 'David',
                ],
            ];

            $subscriptions = [];

            foreach ($customers as $email => $data) {

                $customer = DB::table('customers')
                    ->where('merchant_id', $merchant->id)
                    ->where('email', $email)
                    ->first();

                if (!$customer) {
                    throw new RuntimeException(
                        "Customer not found: {$email}"
                    );
                }

                $subscription = DB::table('subscriptions')
                    ->where('merchant_id', $merchant->id)
                    ->where('customer_id', $customer->id)
                    ->where('status', 'active')
                    ->first();

                if (!$subscription) {
                    throw new RuntimeException(
                        "Active subscription not found: {$email}"
                    );
                }

                $subscriptions[$email] = [
                    'customer' => $customer,
                    'subscription' => $subscription,
                    'data' => $data,
                ];

                // Align demo billing cycle with December.
                DB::table('subscriptions')
                    ->where('id', $subscription->id)
                    ->update([
                        'current_period_start' => '2026-12-01 00:00:00',
                        'current_period_end' => '2027-01-01 00:00:00',
                        'updated_at' => now(),
                    ]);
            }

            $subscriptionIds = collect($subscriptions)
                ->pluck('subscription.id')
                ->all();

            // Clear only ABC merchant usage data.
            DB::table('daily_usage_aggregates')
                ->whereIn('subscription_id', $subscriptionIds)
                ->delete();

            DB::table('usage_events')
                ->whereIn('subscription_id', $subscriptionIds)
                ->delete();

            // John and Mary: exactly two records per month.
            foreach (['john@example.com', 'mary@example.com'] as $email) {

                $item = $subscriptions[$email];

                foreach ([
                    'november' => ['2026-11-05', '2026-11-20'],
                    'december' => ['2026-12-05', '2026-12-20'],
                ] as $month => $dates) {

                    foreach ($dates as $index => $date) {

                        $quantity = $item['data'][$month][$index];

                        $this->insertUsage(
                            $item['customer']->id,
                            $item['subscription']->id,
                            $date,
                            $quantity
                        );
                    }
                }

                echo $item['data']['name'] .
                    " demo usage inserted.\n";
            }

            // David: 25 records each month.
            $david = $subscriptions['david@example.com'];

            for ($day = 1; $day <= 25; $day++) {

                $novemberDate = sprintf(
                    '2026-11-%02d',
                    $day
                );

                $decemberDate = sprintf(
                    '2026-12-%02d',
                    $day
                );

                $this->insertUsage(
                    $david['customer']->id,
                    $david['subscription']->id,
                    $novemberDate,
                    40
                );

                $this->insertUsage(
                    $david['customer']->id,
                    $david['subscription']->id,
                    $decemberDate,
                    12
                );
            }

            echo "David demo usage inserted.\n";
        });

        echo "Demo usage data completed successfully.\n";
    }

    private function insertUsage(
        int $customerId,
        int $subscriptionId,
        string $date,
        int $quantity
    ): void {

        $subscription = DB::table('subscriptions')
            ->where('id', $subscriptionId)
            ->first();

        $merchantId = $subscription->merchant_id;

        $eventType = 'demo_api_call';

        $idempotencyKey = 'demo-' .
            $subscriptionId . '-' . $date;

        $now = now();

        DB::table('usage_events')->insert([
            'merchant_id' => $merchantId,
            'customer_id' => $customerId,
            'subscription_id' => $subscriptionId,
            'idempotency_key' => $idempotencyKey,
            'event_type' => $eventType,
            'quantity' => $quantity,
            'usage_date' => $date,
            'occurred_at' => $date . ' 12:00:00',
            'metadata' => json_encode([
                'source' => 'demo_seeder',
            ]),
            'aggregated_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('daily_usage_aggregates')->updateOrInsert(
            [
                'subscription_id' => $subscriptionId,
                'usage_date' => $date,
                'event_type' => $eventType,
            ],
            [
                'merchant_id' => $merchantId,
                'customer_id' => $customerId,
                'total_quantity' => $quantity,
                'event_count' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
