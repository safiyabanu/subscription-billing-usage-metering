<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Subscription;
use App\Models\UsageEvent;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UsageController extends Controller
{
    /**
     * Accept a usage event from an authenticated customer.
     */
    public function store(Request $request)
    {
        // Sanctum accepts different authenticatable models.
        // Explicitly allow customers only.
        $customer = $request->user();

        if (!$customer instanceof Customer) {
            return response()->json([
                'message' => 'Only customers can submit usage.',
            ], 403);
        }

        // Validate incoming request.
        $validated = $request->validate([
            'subscription_id' => [
                'required',
                'integer',
            ],
            'idempotency_key' => [
                'required',
                'string',
                'max:100',
            ],
            'event_type' => [
                'required',
                'string',
                'max:100',
            ],
            'quantity' => [
                'required',
                'integer',
                'min:1',
            ],
            'occurred_at' => [
                'nullable',
                'date',
            ],
            'metadata' => [
                'nullable',
                'array',
            ],
        ]);

        // Find the subscription belonging to this customer.
        // A customer must never submit usage for another customer's subscription.
        $subscription = Subscription::query()
            ->where('id', $validated['subscription_id'])
            ->where('customer_id', $customer->id)
            ->where('merchant_id', $customer->merchant_id)
            ->where('status', 'active')
            ->first();

        if (!$subscription) {
            return response()->json([
                'message' => 'Invalid or inactive subscription.',
            ], 422);
        }

        $occurredAt = isset($validated['occurred_at'])
            ? Carbon::parse($validated['occurred_at'])
            : now();

        // Usage must belong to the subscription's current billing period.
        if (
            $occurredAt->lt($subscription->started_at) ||
            $occurredAt->lt($subscription->current_period_start) ||
            !$occurredAt->lt($subscription->current_period_end)
        ) {
            return response()->json([
                'message' => 'Usage timestamp is outside the subscription billing period.',
            ], 422);
        }

        $eventData = [
            'merchant_id' => $customer->merchant_id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'idempotency_key' => $validated['idempotency_key'],
            'event_type' => $validated['event_type'],
            'quantity' => $validated['quantity'],
            'usage_date' => $occurredAt->toDateString(),
            'occurred_at' => $occurredAt,
            'metadata' => $validated['metadata'] ?? null,
        ];

        try {
            // One insert per request. The database unique index protects
            // against simultaneous duplicate requests.
            $usageEvent = DB::transaction(function () use ($eventData) {
                return UsageEvent::create($eventData);
            });

            return response()->json([
                'message' => 'Usage recorded successfully.',
                'duplicate' => false,
                'data' => [
                    'id' => $usageEvent->id,
                    'subscription_id' => $usageEvent->subscription_id,
                    'event_type' => $usageEvent->event_type,
                    'quantity' => $usageEvent->quantity,
                    'usage_date' => $usageEvent->usage_date->toDateString(),
                    'idempotency_key' => $usageEvent->idempotency_key,
                ],
            ], 201);

        } catch (QueryException $exception) {

            // A concurrent request may have inserted the same key first.
            // Check whether this is actually an idempotency-key collision.
            $existingEvent = UsageEvent::query()
                ->where('merchant_id', $customer->merchant_id)
                ->where('idempotency_key', $validated['idempotency_key'])
                ->first();

            if (!$existingEvent) {
                // This was another database error, not a duplicate request.
                throw $exception;
            }

            // Same key must represent exactly the same logical request.
            $sameRequest =
                (int) $existingEvent->customer_id === (int) $customer->id &&
                (int) $existingEvent->subscription_id === (int) $subscription->id &&
                $existingEvent->event_type === $validated['event_type'] &&
                (int) $existingEvent->quantity === (int) $validated['quantity'] &&
                $existingEvent->occurred_at->equalTo($occurredAt);

            if (!$sameRequest) {
                return response()->json([
                    'message' => 'This idempotency key was already used with different request data.',
                ], 409);
            }

            return response()->json([
                'message' => 'This usage event was already recorded.',
                'duplicate' => true,
                'data' => [
                    'id' => $existingEvent->id,
                    'subscription_id' => $existingEvent->subscription_id,
                    'event_type' => $existingEvent->event_type,
                    'quantity' => $existingEvent->quantity,
                    'usage_date' => $existingEvent->usage_date->toDateString(),
                    'idempotency_key' => $existingEvent->idempotency_key,
                ],
            ], 200);
        }
    }
}