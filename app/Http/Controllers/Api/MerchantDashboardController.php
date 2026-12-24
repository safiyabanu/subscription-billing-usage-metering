<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MerchantDashboardController extends Controller
{
    public function index(Request $request)
    {
        $merchant = $request->user('merchant') ?? $request->user();

        if (!$merchant instanceof Merchant) {
            return response()->json([
                'message' => 'Unauthorized merchant access.',
            ], 403);
        }

        $merchantId = $merchant->id;
        $now = now();

        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $today = $now->toDateString();

        /*
        |--------------------------------------------------------------------------
        | 1. GET ALL ACTIVE PLANS FOR THIS MERCHANT
        |--------------------------------------------------------------------------
        */

        $merchantPlans = Plan::where('merchant_id', $merchantId)
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | 2. GET ACTIVE SUBSCRIPTIONS
        |--------------------------------------------------------------------------
        */

        $allSubscriptions = Subscription::where('merchant_id', $merchantId)
            ->where('status', 'active')
            ->with([
                'customer:id,name',
                'plan:id,name',
            ])
            ->get();

        /*
        |--------------------------------------------------------------------------
        | 3. BUILD PLAN DROPDOWN DATA
        |--------------------------------------------------------------------------
        */

        $activePlans = $merchantPlans->map(function ($plan) use ($allSubscriptions) {

            $subscriptionCount = $allSubscriptions
                ->where('plan_id', $plan->id)
                ->count();

            return [
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'billing_cycle' => $plan->billing_cycle,
                'base_price' => (float) $plan->base_price,
                'included_units' => (int) $plan->included_units,
                'overage_rate' => (float) $plan->overage_rate,
                'active_subscriptions' => $subscriptionCount,
            ];
        })->values();

        /*
        |--------------------------------------------------------------------------
        | 4. SELECTED PLAN
        |--------------------------------------------------------------------------
        |
        | No plan_id in URL = latest active plan.
        | plan_id=all = all plans.
        | plan_id=1 = selected plan.
        |
        */

        $requestedPlanId = $request->query('plan_id');

        if ($requestedPlanId === null) {

            // Latest created active plan is selected by default.
            $selectedPlanId = $merchantPlans->first()?->id;

        } elseif ($requestedPlanId === 'all') {

            $selectedPlanId = 'all';

        } else {

            $selectedPlan = $merchantPlans->firstWhere(
                'id',
                (int) $requestedPlanId
            );

            if (!$selectedPlan) {
                return response()->json([
                    'message' => 'Invalid plan selection.',
                ], 422);
            }

            $selectedPlanId = $selectedPlan->id;
        }

        /*
        |--------------------------------------------------------------------------
        | 5. FILTER SUBSCRIPTIONS BY SELECTED PLAN
        |--------------------------------------------------------------------------
        */

        if ($selectedPlanId === 'all') {

            $subscriptions = $allSubscriptions;

        } elseif ($selectedPlanId !== null) {

            $subscriptions = $allSubscriptions->where(
                'plan_id',
                (int) $selectedPlanId
            );

        } else {

            $subscriptions = collect();
        }

        $subscriptionIds = $subscriptions->pluck('id')->values();

        /*
        |--------------------------------------------------------------------------
        | 6. CURRENT CYCLE USAGE AND PROJECTED OVERAGE REVENUE
        |--------------------------------------------------------------------------
        */

        
/*
|--------------------------------------------------------------------------
| 6. CURRENT CYCLE USAGE AND PROJECTED OVERAGE REVENUE
|--------------------------------------------------------------------------
*/

$currentCycleUsage = 0;
$currentCycleIncludedUnits = 0;
$projectedOverageRevenue = 0;

foreach ($subscriptions as $subscription) {

    if (
        !$subscription->current_period_start ||
        !$subscription->current_period_end
    ) {
        continue;
    }

    $periodStart = Carbon::parse(
        $subscription->current_period_start
    );

    $periodEnd = Carbon::parse(
        $subscription->current_period_end
    );

    // Ignore subscriptions whose billing cycle has not started.
    if ($periodStart->greaterThan($now)) {
        continue;
    }

    // Count usage only up to today or the cycle end date.
    $usageEndDate = $now->lessThan($periodEnd)
        ? $now->toDateString()
        : $periodEnd->toDateString();

    $periodStartDate = $periodStart->toDateString();

    // Get this customer's usage for their current billing cycle.
    $usageSoFar = (int) DB::table('daily_usage_aggregates')
        ->where('merchant_id', $merchantId)
        ->where('subscription_id', $subscription->id)
        ->whereDate('usage_date', '>=', $periodStartDate)
        ->whereDate('usage_date', '<=', $usageEndDate)
        ->sum('total_quantity');

    // Add each customer's usage to the merchant's total.
    $currentCycleUsage += $usageSoFar;

    // Add each customer's included allowance.
    $includedUnits = (int) $subscription->included_units;

    $currentCycleIncludedUnits += $includedUnits;

    // Calculate projected overage separately for each subscription.
    $overageRate = (float) $subscription->overage_rate;

    $elapsedSeconds = max(
        0,
        $now->timestamp - $periodStart->timestamp
    );

    $totalCycleSeconds = max(
        1,
        $periodEnd->timestamp - $periodStart->timestamp
    );

    $minimumProjectionSeconds = 3 * 24 * 60 * 60;

    if ($elapsedSeconds < $minimumProjectionSeconds) {
        continue;
    }

    $elapsedRatio = min(
        1,
        $elapsedSeconds / $totalCycleSeconds
    );

    if ($elapsedRatio <= 0) {
        continue;
    }

    $projectedUsage = $usageSoFar / $elapsedRatio;

    $projectedOverageUnits = max(
        0,
        $projectedUsage - $includedUnits
    );

    $projectedOverageRevenue +=
        $projectedOverageUnits * $overageRate;
}

        /*
        |--------------------------------------------------------------------------
        | 7. TOP FIVE CUSTOMERS BY USAGE THIS MONTH
        |--------------------------------------------------------------------------
        */

        $topCustomers = collect();

        if ($subscriptionIds->isNotEmpty()) {

            $topCustomers = DB::table('daily_usage_aggregates as usage')
                ->join(
                    'customers',
                    'customers.id',
                    '=',
                    'usage.customer_id'
                )
                ->join(
                    'subscriptions',
                    'subscriptions.id',
                    '=',
                    'usage.subscription_id'
                )
                ->join(
                    'plans',
                    'plans.id',
                    '=',
                    'subscriptions.plan_id'
                )
                ->where('usage.merchant_id', $merchantId)
                ->whereIn('usage.subscription_id', $subscriptionIds)
                ->whereBetween('usage.usage_date', [
                    $monthStart,
                    $today,
                ])
                ->select(
                    'customers.id as customer_id',
                    'customers.name as customer_name',
                    'plans.name as plan_name',
                    DB::raw('SUM(usage.total_quantity) as total_usage')
                )
                ->groupBy(
                    'customers.id',
                    'customers.name',
                    'plans.name',
                    'subscriptions.plan_id'
                )
                ->orderByDesc('total_usage')
                ->limit(5)
                ->get();
        }

        /*
        |--------------------------------------------------------------------------
        | 8. CHURN RISK CUSTOMERS
        |--------------------------------------------------------------------------
        |
        | Compare previous month usage with current month usage
        | up to the same day of the month.
        |
        */

        $previousMonthStartDate = $now->copy()
            ->subMonthNoOverflow()
            ->startOfMonth();

        $previousMonthStart = $previousMonthStartDate->toDateString();

        $previousMonthEnd = $previousMonthStartDate->copy()
            ->addDays($now->day - 1);

        $previousMonthLastDay = $previousMonthStartDate->copy()
            ->endOfMonth();

        if ($previousMonthEnd->greaterThan($previousMonthLastDay)) {
            $previousMonthEnd = $previousMonthLastDay;
        }

        $previousMonthEnd = $previousMonthEnd->toDateString();

        $previousUsage = collect();
        $currentUsage = collect();

        if ($subscriptionIds->isNotEmpty()) {

            $previousUsage = DB::table('daily_usage_aggregates')
                ->where('merchant_id', $merchantId)
                ->whereIn('subscription_id', $subscriptionIds)
                ->whereBetween('usage_date', [
                    $previousMonthStart,
                    $previousMonthEnd,
                ])
                ->select(
                    'customer_id',
                    DB::raw('SUM(total_quantity) as total_usage')
                )
                ->groupBy('customer_id')
                ->pluck('total_usage', 'customer_id');

            $currentUsage = DB::table('daily_usage_aggregates')
                ->where('merchant_id', $merchantId)
                ->whereIn('subscription_id', $subscriptionIds)
                ->whereBetween('usage_date', [
                    $monthStart,
                    $today,
                ])
                ->select(
                    'customer_id',
                    DB::raw('SUM(total_quantity) as total_usage')
                )
                ->groupBy('customer_id')
                ->pluck('total_usage', 'customer_id');
        }

        $churnRiskCustomers = [];

        foreach ($previousUsage as $customerId => $previous) {

            $previous = (int) $previous;
            $current = (int) ($currentUsage[$customerId] ?? 0);

            if ($previous <= 0) {
                continue;
            }

            $dropPercentage = (
                ($previous - $current) / $previous
            ) * 100;

            if ($dropPercentage > 50) {

                $customer = DB::table('customers')
                    ->where('merchant_id', $merchantId)
                    ->where('id', $customerId)
                    ->first(['id', 'name', 'email']);

                if ($customer) {
                    $churnRiskCustomers[] = [
                        'customer_id' => $customer->id,
                        'customer_name' => $customer->name,
                        'email' => $customer->email,
                        'previous_month_usage' => $previous,
                        'current_month_usage' => $current,
                        'usage_drop_percentage' => round(
                            $dropPercentage,
                            2
                        ),
                    ];
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 9. DAILY USAGE TREND - LAST 30 DAYS
        |--------------------------------------------------------------------------
        */

        $trendStart = $now->copy()
            ->subDays(29)
            ->toDateString();

        $dailyUsage = collect();

        if ($subscriptionIds->isNotEmpty()) {

            $dailyUsage = DB::table('daily_usage_aggregates')
                ->where('merchant_id', $merchantId)
                ->whereIn('subscription_id', $subscriptionIds)
                ->whereBetween('usage_date', [
                    $trendStart,
                    $today,
                ])
                ->select(
                    'usage_date',
                    DB::raw('SUM(total_quantity) as total_usage')
                )
                ->groupBy('usage_date')
                ->get()
                ->keyBy('usage_date');
        }

        $dailyUsageTrend = [];

        for ($i = 0; $i < 30; $i++) {

            $date = $now->copy()
                ->subDays(29 - $i)
                ->toDateString();

            $dailyUsageTrend[] = [
                'date' => $date,
                'usage' => (int) (
                    $dailyUsage[$date]->total_usage ?? 0
                ),
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | 10. DASHBOARD RESPONSE
        |--------------------------------------------------------------------------
        */

        return response()->json([

            'message' => 'Merchant dashboard analytics retrieved successfully.',

            'periods' => [
                'current_month_start' => $monthStart,
                'current_month_end' => $today,
                'trend_start' => $trendStart,
                'trend_end' => $today,
            ],

            'selected_plan_id' => $selectedPlanId,

            'data' => [

                // All active merchant plans for dropdown.
                'active_plans' => $activePlans,

                // Analytics for the selected plan.
                'current_cycle_usage' => $currentCycleUsage,

                'current_cycle_included_units' => $currentCycleIncludedUnits,

                'projected_overage_revenue' => round(
                    $projectedOverageRevenue,
                    2
                ),

                'top_5_customers_by_usage' => $topCustomers,

                'churn_risk_customers' => $churnRiskCustomers,

                'daily_usage_trend' => $dailyUsageTrend,
            ],
        ]);
    }
}
