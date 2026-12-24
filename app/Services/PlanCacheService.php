<?php
namespace App\Services;

use App\Models\Plan;
use Illuminate\Support\Facades\Cache;

class PlanCacheService
{
    private const CACHE_TTL = 600; // 10 minutes

    /**
     * Get all active plans for a merchant.
     */
    public function getActivePlans(int $merchantId): array
    {
        $cacheKey = "merchant:{$merchantId}:active_plans";

        return Cache::remember(
            $cacheKey,
            self::CACHE_TTL,
            function () use ($merchantId) {

                return Plan::query()
                    ->where('merchant_id', $merchantId)
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->get([
                        'id',
                        'merchant_id',
                        'name',
                        'base_price',
                        'billing_cycle',
                        'included_units',
                        'overage_rate',
                        'status',
                    ])
                    ->toArray();
            }
        );
    }

    /**
     * Get one active plan's pricing details.
     */
    public function getActivePlanPricing(
        int $merchantId,
        int $planId
    ): ?array {

        $cacheKey = "merchant:{$merchantId}:plan:{$planId}:pricing";

        return Cache::remember(
            $cacheKey,
            self::CACHE_TTL,
            function () use ($merchantId, $planId) {

                $plan = Plan::query()
                    ->where('merchant_id', $merchantId)
                    ->where('id', $planId)
                    ->where('status', 'active')
                    ->first([
                        'id',
                        'merchant_id',
                        'name',
                        'base_price',
                        'billing_cycle',
                        'included_units',
                        'overage_rate',
                        'status',
                    ]);

                return $plan?->toArray();
            }
        );
    }

    /**
     * Clear cached plan data after changes.
     */
    public function forgetMerchantPlans(
        int $merchantId,
        ?int $planId = null
    ): void {

        Cache::forget("merchant:{$merchantId}:active_plans");

        if ($planId !== null) {
            Cache::forget(
                "merchant:{$merchantId}:plan:{$planId}:pricing"
            );
        }
    }
}
