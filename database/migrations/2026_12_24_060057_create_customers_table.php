<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')
                ->constrained('merchants')
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('email');
            $table->string('password');

            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamps();

            // A customer email must be unique within a merchant.
            $table->unique(['merchant_id', 'email']);

            // Helps retrieve customers belonging to a merchant.
            $table->index(['merchant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};