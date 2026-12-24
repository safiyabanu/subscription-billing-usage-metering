<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usage_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')
                ->constrained('merchants')
                ->restrictOnDelete();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            $table->foreignId('subscription_id')
                ->constrained('subscriptions')
                ->restrictOnDelete();

            // Unique key supplied by the caller for retry safety.
            $table->string('idempotency_key', 100);

            // Example: api_call, storage, messages
            $table->string('event_type', 50)->default('api_call');

            // Number of units represented by this event.
            $table->unsignedBigInteger('quantity');

            // Date used for daily aggregation.
            $table->date('usage_date');

            $table->dateTime('occurred_at');

            // Optional extra information about the event.
            $table->json('metadata')->nullable();

            $table->timestamps();

            // Prevent duplicate events from being counted twice.
            $table->unique(
                ['merchant_id', 'idempotency_key'],
                'usage_events_merchant_idempotency_unique'
            );

            // Useful for customer usage queries by date.
            $table->index(
                ['subscription_id', 'usage_date'],
                'usage_subscription_date_index'
            );

            // Useful for merchant dashboard queries.
            $table->index(
                ['merchant_id', 'usage_date'],
                'usage_merchant_date_index'
            );

            // Useful for customer-specific reporting.
            $table->index(
                ['customer_id', 'usage_date'],
                'usage_customer_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_events');
    }
};