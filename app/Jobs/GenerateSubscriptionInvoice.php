<?php

namespace App\Jobs;

use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class GenerateSubscriptionInvoice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(
        public int $subscriptionId,
        public bool $force = false
    ) {}

    public function handle(): void
    {
        DB::transaction(function () {

            // Lock subscription to prevent concurrent invoice generation.
            $subscription = Subscription::query()
                ->where('id', $this->subscriptionId)
                ->lockForUpdate()
                ->first();

            if (!$subscription || $subscription->status !== 'active') {
                return;
            }

            $periodStart = Carbon::parse(
                $subscription->current_period_start
            );

            $periodEnd = Carbon::parse(
                $subscription->current_period_end
            );

            $periodStartDate = $periodStart->toDateString();
            $periodEndDate = $periodEnd->toDateString();

            // Check whether an invoice already exists for this period.
            $existingInvoice = DB::table('invoices')
                ->where('subscription_id', $subscription->id)
                ->where('period_start', $periodStartDate)
                ->where('period_end', $periodEndDate)
                ->exists();

            if ($existingInvoice) {
                return;
            }

            // Get plan changes during this billing period.
            $changes = DB::table('subscription_plan_changes')
                ->where('subscription_id', $subscription->id)
                ->where('effective_at', '>', $periodStart)
                ->where('effective_at', '<', $periodEnd)
                ->orderBy('effective_at')
                ->orderBy('id')
                ->get();

            // Original pricing at the beginning of the cycle.
            if ($changes->isNotEmpty()) {

                $initialBasePrice = (float) $changes->first()->old_base_price;

                $initialIncludedUnits = (int) $changes->first()->old_included_units;

                $initialPlanId = $changes->first()->old_plan_id
                    ?? $subscription->plan_id;

            } else {

                $initialBasePrice = (float) $subscription->base_price;

                $initialIncludedUnits = (int) $subscription->included_units;

                $initialPlanId = $subscription->plan_id;
            }

            // Calculate the active portion of this billing cycle.
            $startedAt = Carbon::parse($subscription->started_at);

            $activeStart = $startedAt->greaterThan($periodStart)
                ? $startedAt
                : $periodStart->copy();

            $cycleSeconds = max(
                1,
                $periodEnd->getTimestamp() - $periodStart->getTimestamp()
            );

            $activeSeconds = max(
                0,
                $periodEnd->getTimestamp() - $activeStart->getTimestamp()
            );

            // Prorated base charge for initial subscription.
            $baseAmount = round(
                $initialBasePrice * ($activeSeconds / $cycleSeconds),
                2
            );

            // Add plan-change adjustments recorded in Step 7.
            $prorationAmount = round(
                (float) $changes->sum('proration_amount'),
                2
            );

            /*
             * Calculate included units based on how long
             * each plan was active during this billing period.
             */
            $weightedIncludedUnits = 0;

            $cursor = $activeStart->copy();

            $currentIncludedUnits = $initialIncludedUnits;

            foreach ($changes as $change) {

                $changeAt = Carbon::parse($change->effective_at);

                if ($changeAt->lessThanOrEqualTo($cursor)) {

                    $currentIncludedUnits = (int) $change->new_included_units;

                    continue;
                }

                if ($changeAt->greaterThanOrEqualTo($periodEnd)) {
                    continue;
                }

                $segmentSeconds = max(
                    0,
                    $changeAt->getTimestamp() - $cursor->getTimestamp()
                );

                $weightedIncludedUnits +=
                    $currentIncludedUnits *
                    ($segmentSeconds / $cycleSeconds);

                $cursor = $changeAt;

                $currentIncludedUnits = (int) $change->new_included_units;
            }

            // Calculate the final plan segment.
            $remainingSeconds = max(
                0,
                $periodEnd->getTimestamp() - $cursor->getTimestamp()
            );

            $weightedIncludedUnits +=
                $currentIncludedUnits *
                ($remainingSeconds / $cycleSeconds);

            $includedUnits = (int) floor($weightedIncludedUnits);

            // Read precomputed daily aggregates, not raw usage events.
            $actualUsage = (int) DB::table('daily_usage_aggregates')
                ->where('subscription_id', $subscription->id)
                ->where('usage_date', '>=', $periodStartDate)
                ->where('usage_date', '<', $periodEndDate)
                ->sum('total_quantity');

            // Current plan's overage rate.
            $overageRate = (float) $subscription->overage_rate;

            $overageUnits = max(
                0,
                $actualUsage - $includedUnits
            );

            $overageAmount = round(
                $overageUnits * $overageRate,
                2
            );

            $totalAmount = round(
                $baseAmount +
                $prorationAmount +
                $overageAmount,
                2
            );

            $invoiceNumber = sprintf(
                'INV-%d-%s-%s',
                $subscription->id,
                $periodStart->format('Ymd'),
                $periodEnd->format('Ymd')
            );

            // Create invoice.
            $invoiceId = DB::table('invoices')->insertGetId([
                'merchant_id' => $subscription->merchant_id,
                'customer_id' => $subscription->customer_id,
                'subscription_id' => $subscription->id,
                'invoice_number' => $invoiceNumber,
                'period_start' => $periodStartDate,
                'period_end' => $periodEndDate,
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => 'unpaid',
                'base_amount' => $baseAmount,
                'overage_amount' => $overageAmount,
                'proration_amount' => $prorationAmount,
                'adjustment_amount' => 0,
                'total_amount' => $totalAmount,
                'paid_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Base plan line item.
            DB::table('invoice_line_items')->insert([
                'invoice_id' => $invoiceId,
                'item_type' => 'base',
                'description' => 'Subscription base charge',
                'quantity' => 1,
                'unit_price' => $baseAmount,
                'amount' => $baseAmount,
                'plan_id' => $initialPlanId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Plan upgrade/downgrade adjustment.
            if ($prorationAmount != 0) {

                DB::table('invoice_line_items')->insert([
                    'invoice_id' => $invoiceId,
                    'item_type' => 'proration',
                    'description' => 'Prorated plan change adjustment',
                    'quantity' => 1,
                    'unit_price' => $prorationAmount,
                    'amount' => $prorationAmount,
                    'plan_id' => $subscription->plan_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Overage line item.
            if ($overageUnits > 0) {

                DB::table('invoice_line_items')->insert([
                    'invoice_id' => $invoiceId,
                    'item_type' => 'overage',
                    'description' => 'Additional usage charges',
                    'quantity' => $overageUnits,
                    'unit_price' => $overageRate,
                    'amount' => $overageAmount,
                    'plan_id' => $subscription->plan_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            /*
             * Advance the billing period only during normal
             * scheduled invoice generation.
             *
             * When --force is used for demo testing, keep the
             * existing billing period unchanged.
             */
            if (!$this->force) {

                $nextPeriodStart = $periodEnd->copy();

                if ($subscription->billing_cycle === 'yearly') {

                    $nextPeriodEnd = $nextPeriodStart->copy()
                        ->addYearNoOverflow();

                } else {

                    $nextPeriodEnd = $nextPeriodStart->copy()
                        ->addMonthNoOverflow();
                }

                DB::table('subscriptions')
                    ->where('id', $subscription->id)
                    ->update([
                        'current_period_start' => $nextPeriodStart,
                        'current_period_end' => $nextPeriodEnd,
                        'updated_at' => now(),
                    ]);
            }
        });
    }
}