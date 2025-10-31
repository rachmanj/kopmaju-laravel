<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('savings_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->decimal('minimum_balance', 15, 2)->default(0);
            $table->decimal('interest_rate', 5, 2)->default(0); // Annual interest rate in percentage
            $table->enum('interest_calculation', ['daily', 'monthly', 'yearly'])->default('monthly');
            $table->integer('minimum_deposit')->default(0);
            $table->integer('maximum_deposit')->nullable();
            $table->integer('minimum_withdrawal')->default(0);
            $table->integer('maximum_withdrawal')->nullable();
            $table->integer('withdrawal_limit_per_day')->nullable();
            $table->integer('withdrawal_limit_per_month')->nullable();
            $table->boolean('requires_approval')->default(false);
            $table->boolean('allows_partial_withdrawal')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('savings_types');
    }
};
