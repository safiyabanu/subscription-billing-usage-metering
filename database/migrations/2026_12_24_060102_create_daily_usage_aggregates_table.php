<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_usage_aggregates', function (Blueprint $table) {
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

            $table->string('event_type', 50)->default('api_call');

            $table->date('usage_date');

            // Total usage units for that day and event type.
            $table->unsignedBigInteger('total_quantity')->default(0);

            // Number of raw events included in the aggregate.
            $table->unsignedBigInteger('event_count')->default(0);

            $table->timestamps();

            // One aggregate row per subscription, day and event type.
            $table->unique(
                ['subscription_id', 'usage_date', 'event_type'],
                'daily_usage_subscription_date_type_unique'
            );

            $table->index(
                ['merchant_id', 'usage_date'],
                'daily_usage_merchant_date_index'
            );

            $table->index(
                ['customer_id', 'usage_date'],
                'daily_usage_customer_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_usage_aggregates');
    }
};