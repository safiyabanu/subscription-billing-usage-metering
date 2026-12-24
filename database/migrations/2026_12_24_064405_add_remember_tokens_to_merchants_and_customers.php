<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            //$table->rememberToken();
        });

        Schema::table('customers', function (Blueprint $table) {
          //  $table->rememberToken();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropRememberToken();
        });

        Schema::table('merchants', function (Blueprint $table) {
            $table->dropRememberToken();
        });
    }
};