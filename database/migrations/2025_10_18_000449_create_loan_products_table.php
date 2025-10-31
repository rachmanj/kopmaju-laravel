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
        Schema::create('loan_products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->enum('type', ['regular', 'productive', 'emergency']);
            $table->decimal('min_amount', 15, 2);
            $table->decimal('max_amount', 15, 2);
            $table->decimal('interest_rate', 5, 2); // Annual percentage
            $table->enum('interest_type', ['flat_rate', 'declining_balance']);
            $table->integer('min_term_months');
            $table->integer('max_term_months');
            $table->enum('installment_frequency', ['weekly', 'monthly', 'quarterly']);
            $table->decimal('processing_fee_rate', 5, 2)->default(0); // Percentage
            $table->decimal('late_payment_penalty_rate', 5, 2)->default(0); // Daily penalty rate
            $table->boolean('requires_guarantor')->default(false);
            $table->boolean('requires_collateral')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_products');
    }
};
