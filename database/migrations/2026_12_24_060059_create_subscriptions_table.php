<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')
                ->constrained('merchants')
                ->restrictOnDelete();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->restrictOnDelete();

            // active, cancelled, expired
            $table->string('status')->default('active');

            $table->dateTime('started_at');

            $table->dateTime('current_period_start');
            $table->dateTime('current_period_end');

            $table->dateTime('cancelled_at')->nullable();

            // Snapshot of plan pricing at subscription time.
            $table->decimal('base_price', 12, 2);
            $table->string('billing_cycle', 20);
            $table->unsignedBigInteger('included_units');
            $table->decimal('overage_rate', 12, 4);

            $table->timestamps();

            $table->index(['merchant_id', 'status']);
            $table->index(['customer_id', 'status']);
            $table->index(['status', 'current_period_end']);
            $table->index(['merchant_id', 'current_period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};