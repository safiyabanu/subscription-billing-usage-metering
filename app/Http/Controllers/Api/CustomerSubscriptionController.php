<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Services\PlanCacheService;

class CustomerSubscriptionController extends Controller
{
    /**
     * Ensure the authenticated Sanctum token belongs to a customer.
     */
    private function getCustomer(Request $request): ?Customer
    {
        $user = $request->user();

        return $user instanceof Customer ? $user : null;
    }

    /**
     * 1. Discover active plans belonging to customer's merchant.
     */
    public function availablePlans(Request $request)
    {
        $customer = $this->getCustomer($request);

        if (!$customer) {
            return response()->json([
                'message' => 'Customer authentication required.',
            ], 403);
        }

        // $plans = $customer->merchant()
        //     ->first()
        //     ->plans()
        //     ->where('status', 'active')
        //     ->select([
        //         'id',
        //         'name',
        //         'base_price',
        //         'billing_cycle',
        //         'included_units',
        //         'overage_rate',
        //     ])
        //     ->get();

        $plans = app(PlanCacheService::class)
        ->getActivePlans($customer->merchant_id);

        return response()->json([
            'message' => 'Available plans retrieved successfully.',
            'data' => $plans,
        ]);
        
    }

public function planDetails(Request $request, int $planId)
{
    $customer = $this->getCustomer($request);

    if (!$customer) {
        return response()->json([
            'message' => 'Only customers can view plans.',
        ], 403);
    }

    $plan = app(PlanCacheService::class)
        ->getActivePlanPricing(
            $customer->merchant_id,
            $planId
        );

    if (!$plan) {
        return response()->json([
            'message' => 'Plan not found.',
        ], 404);
    }

    return response()->json([
        'data' => $plan,
    ]);
}


    /**
     * 2. Subscribe customer to a plan.
     */
    public function subscribe(Request $request)
    {
        $customer = $this->getCustomer($request);

        if (!$customer) {
            return response()->json([
                'message' => 'Customer authentication required.',
            ], 403);
        }

        $validated = $request->validate([
            'plan_id' => ['required', 'integer'],
        ]);

        $result = DB::transaction(function () use (
            $customer,
            $validated
        ) {
            // Lock customer row to prevent concurrent subscriptions.
            $lockedCustomer = Customer::whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Find plan only within customer's merchant.
            $plan = $lockedCustomer->merchant
                ->plans()
                ->where('status', 'active')
                ->find($validated['plan_id']);

            if (!$plan) {
                throw ValidationException::withMessages([
                    'plan_id' => 'Selected plan is unavailable for this merchant.',
                ]);
            }

            // Prevent multiple active subscriptions.
            $existingSubscription = Subscription::where(
                'customer_id',
                $lockedCustomer->id
            )
                ->where('merchant_id', $lockedCustomer->merchant_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if ($existingSubscription) {
                throw ValidationException::withMessages([
                    'subscription' => 'Customer already has an active subscription. Use the change-plan API instead.',
                ]);
            }

            $start = now();

            $periodStart = $start->copy();

            if ($plan->billing_cycle === 'yearly') {
                $periodEnd = $periodStart->copy()->addYearNoOverflow();
            } else {
                $periodEnd = $periodStart->copy()->addMonthNoOverflow();
            }

            // Save subscription and pricing snapshots.
            $subscription = Subscription::create([
                'merchant_id' => $lockedCustomer->merchant_id,
                'customer_id' => $lockedCustomer->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'started_at' => $start,
                'current_period_start' => $periodStart,
                'current_period_end' => $periodEnd,
                'base_price' => $plan->base_price,
                'billing_cycle' => $plan->billing_cycle,
                'included_units' => $plan->included_units,
                'overage_rate' => $plan->overage_rate,
            ]);

            return $subscription;
        });

        return response()->json([
            'message' => 'Subscription created successfully.',
            'data' => $result->load('plan'),
        ], 201);
    }

    /**
     * 3. Get customer's current active subscription.
     */
    public function currentSubscription(Request $request)
    {
        $customer = $this->getCustomer($request);

        if (!$customer) {
            return response()->json([
                'message' => 'Customer authentication required.',
            ], 403);
        }

        $subscription = $customer->subscriptions()
            ->where('status', 'active')
            ->with('plan')
            ->latest('id')
            ->first();

        if (!$subscription) {
            return response()->json([
                'message' => 'No active subscription found.',
            ], 404);
        }

        return response()->json([
            'data' => $subscription,
        ]);
    }

    /**
     * 4. Change customer's plan.
     *
     * Current billing period is preserved.
     * Proration is calculated for the remaining time.
     */
    public function changePlan(Request $request)
    {
        $customer = $this->getCustomer($request);

        if (!$customer) {
            return response()->json([
                'message' => 'Customer authentication required.',
            ], 403);
        }

        $validated = $request->validate([
            'plan_id' => ['required', 'integer'],
        ]);

        $result = DB::transaction(function () use (
            $customer,
            $validated
        ) {
            $subscription = Subscription::where(
                'customer_id',
                $customer->id
            )
                ->where('merchant_id', $customer->merchant_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (!$subscription) {
                throw ValidationException::withMessages([
                    'subscription' => 'No active subscription found.',
                ]);
            }

            $newPlan = $customer->merchant
                ->plans()
                ->where('status', 'active')
                ->find($validated['plan_id']);

            if (!$newPlan) {
                throw ValidationException::withMessages([
                    'plan_id' => 'Selected plan is unavailable.',
                ]);
            }

            if ($subscription->plan_id == $newPlan->id) {
                throw ValidationException::withMessages([
                    'plan_id' => 'Customer is already subscribed to this plan.',
                ]);
            }

            // Keep billing-cycle duration consistent for this change.
            if ($subscription->billing_cycle !== $newPlan->billing_cycle) {
                throw ValidationException::withMessages([
                    'plan_id' => 'Changing billing cycle is not supported mid-cycle. Select a plan with the same billing cycle.',
                ]);
            }

            
            $now = now();

            if ($plan->billing_cycle === 'yearly') {

                $periodStart = $now->copy()->startOfYear();

                $periodEnd = $periodStart->copy()
                    ->addYearNoOverflow();

            } else {

                $periodStart = $now->copy()->startOfMonth();

                $periodEnd = $periodStart->copy()
                    ->addMonthNoOverflow();
            }


            $totalSeconds = $periodStart->diffInSeconds($periodEnd);

            $remainingSeconds = max(
                0,
                $now->diffInSeconds($periodEnd, false)
            );

            $remainingRatio = $totalSeconds > 0
                ? min(1, $remainingSeconds / $totalSeconds)
                : 0;

            $oldPrice = (float) $subscription->base_price;
            $newPrice = (float) $newPlan->base_price;

            // Positive = additional charge.
            // Negative = credit.
            $prorationAmount = round(
                ($newPrice - $oldPrice) * $remainingRatio,
                2
            );

            // Record plan-change history and pricing snapshots.
            DB::table('subscription_plan_changes')->insert([
                'subscription_id' => $subscription->id,
                'old_plan_id' => $subscription->plan_id,
                'new_plan_id' => $newPlan->id,
                'effective_at' => $now,
                'old_base_price' => $subscription->base_price,
                'new_base_price' => $newPlan->base_price,
                'old_included_units' => $subscription->included_units,
                'new_included_units' => $newPlan->included_units,
                'old_overage_rate' => $subscription->overage_rate,
                'new_overage_rate' => $newPlan->overage_rate,
                'proration_amount' => $prorationAmount,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Update subscription pricing snapshot.
            $subscription->update([
                'plan_id' => $newPlan->id,
                'base_price' => $newPlan->base_price,
                'billing_cycle' => $newPlan->billing_cycle,
                'included_units' => $newPlan->included_units,
                'overage_rate' => $newPlan->overage_rate,
            ]);

            return [
                'subscription' => $subscription->fresh()->load('plan'),
                'proration_amount' => $prorationAmount,
            ];
        });

        return response()->json([
            'message' => 'Subscription plan changed successfully.',
            'data' => $result,
        ]);
    }
}
