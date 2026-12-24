<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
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

            $table->string('invoice_number')->unique();

            $table->dateTime('period_start');
            $table->dateTime('period_end');

            $table->date('invoice_date');
            $table->date('due_date')->nullable();

            // active, paid, overdue, void
            $table->string('status')->default('active');

            $table->decimal('base_amount', 12, 2)->default(0);
            $table->decimal('overage_amount', 12, 2)->default(0);
            $table->decimal('proration_amount', 12, 2)->default(0);
            $table->decimal('adjustment_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);

            $table->dateTime('paid_at')->nullable();

            $table->timestamps();

            // Prevent generating two invoices for the same subscription period.
            $table->unique(
                ['subscription_id', 'period_start', 'period_end'],
                'invoices_subscription_period_unique'
            );

            $table->index(['merchant_id', 'invoice_date']);
            $table->index(['customer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};