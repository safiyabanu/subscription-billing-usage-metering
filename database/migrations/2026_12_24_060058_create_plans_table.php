<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')
                ->constrained('merchants')
                ->cascadeOnDelete();

            $table->string('name');

            // Store money in decimal format.
            $table->decimal('base_price', 12, 2);

            // monthly or yearly
            $table->string('billing_cycle', 20);

            // Usage included in the base price.
            $table->unsignedBigInteger('included_units')->default(0);

            // Price charged for every extra unit.
            $table->decimal('overage_rate', 12, 4)->default(0);

            $table->string('status')->default('active');

            $table->timestamps();

            $table->index(['merchant_id', 'status']);
            $table->unique(['merchant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};