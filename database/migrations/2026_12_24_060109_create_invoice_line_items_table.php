<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_line_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('invoice_id')
                ->constrained('invoices')
                ->cascadeOnDelete();

            // base_fee, overage, proration, adjustment
            $table->string('item_type', 30);

            $table->string('description');

            $table->unsignedBigInteger('quantity')->default(1);

            $table->decimal('unit_price', 12, 4)->default(0);

            $table->decimal('amount', 12, 2)->default(0);

            // Optional plan reference for traceability.
            $table->foreignId('plan_id')
                ->nullable()
                ->constrained('plans')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['invoice_id', 'item_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_line_items');
    }
};