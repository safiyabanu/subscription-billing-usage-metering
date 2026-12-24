<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plan_changes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('subscription_id')
                ->constrained('subscriptions')
                ->cascadeOnDelete();

            $table->foreignId('old_plan_id')
                ->nullable()
                ->constrained('plans')
                ->nullOnDelete();

            $table->foreignId('new_plan_id')
                ->constrained('plans')
                ->restrictOnDelete();

            $table->dateTime('effective_at');

            // Pricing snapshots at the time of the change.
            $table->decimal('old_base_price', 12, 2)->nullable();
            $table->decimal('new_base_price', 12, 2);

            $table->unsignedBigInteger('old_included_units')->nullable();
            $table->unsignedBigInteger('new_included_units');

            $table->decimal('old_overage_rate', 12, 4)->nullable();
            $table->decimal('new_overage_rate', 12, 4);

            // Proration amounts can be calculated by the billing service.
            $table->decimal('proration_amount', 12, 2)->default(0);

            $table->timestamps();

            $table->index(['subscription_id', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plan_changes');
    }
};