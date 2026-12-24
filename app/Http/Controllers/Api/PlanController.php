<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\PlanCacheService;

class PlanController extends Controller
{
    // List plans belonging to logged-in merchant
    public function index(Request $request)
    {
        $merchant = $request->user();

        $plans = $merchant->plans()
            ->latest()
            ->paginate(10);

        return response()->json($plans);
    }

    // Create plan
    public function store(Request $request)
    {
        $merchant = $request->user();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('plans', 'name')
                    ->where('merchant_id', $merchant->id),
            ],
            'base_price' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => [
                'required',
                Rule::in(['monthly', 'yearly']),
            ],
            'included_units' => [
                'required',
                'integer',
                'min:0',
            ],
            'overage_rate' => ['required', 'numeric', 'min:0'],
        ]);

        $plan = $merchant->plans()->create([
            ...$validated,
            'status' => 'active',
        ]);
        app(PlanCacheService::class)
    ->forgetMerchantPlans($plan->merchant_id);

        return response()->json([
            'message' => 'Plan created successfully.',
            'data' => $plan,
        ], 201);
    }

    // Show one plan belonging to merchant
    public function show(Request $request, int $id)
    {
        $plan = $request->user()
            ->plans()
            ->findOrFail($id);

        return response()->json([
            'data' => $plan,
        ]);
    }

    // Update plan
    public function update(Request $request, int $id)
    {
        $merchant = $request->user();

        $plan = $merchant->plans()->findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('plans', 'name')
                    ->where('merchant_id', $merchant->id)
                    ->ignore($plan->id),
            ],
            'base_price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'billing_cycle' => [
                'sometimes',
                'required',
                Rule::in(['monthly', 'yearly']),
            ],
            'included_units' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
            ],
            'overage_rate' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
            ],
        ]);

        $plan->update($validated);

        app(PlanCacheService::class)
        ->forgetMerchantPlans(
            $plan->merchant_id,
            $plan->id
        );

        return response()->json([
            'message' => 'Plan updated successfully.',
            'data' => $plan->fresh(),
        ]);
    }

    // Deactivate plan instead of deleting it
    public function deactivate(Request $request, int $id)
    {
        $plan = $request->user()
            ->plans()
            ->findOrFail($id);

        $plan->update([
            'status' => 'inactive',
        ]);

        app(PlanCacheService::class)
        ->forgetMerchantPlans(
            $plan->merchant_id,
            $plan->id
        );

        return response()->json([
            'message' => 'Plan deactivated successfully.',
            'data' => $plan,
        ]);
    }
}