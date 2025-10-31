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
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_number')->unique();
            $table->foreignId('loan_application_id')->constrained()->onDelete('cascade');
            $table->foreignId('member_id')->constrained()->onDelete('cascade');
            $table->foreignId('loan_product_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            $table->decimal('principal_amount', 15, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->enum('interest_type', ['flat_rate', 'declining_balance']);
            $table->integer('term_months');
            $table->enum('installment_frequency', ['weekly', 'monthly', 'quarterly']);
            $table->decimal('installment_amount', 15, 2);
            $table->decimal('total_amount', 15, 2); // Principal + Interest
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('outstanding_amount', 15, 2);
            $table->integer('total_installments');
            $table->integer('paid_installments')->default(0);
            $table->enum('status', ['active', 'completed', 'defaulted', 'restructured', 'written_off']);
            $table->date('disbursement_date');
            $table->date('maturity_date');
            $table->date('last_payment_date')->nullable();
            $table->date('next_payment_due')->nullable();
            $table->decimal('late_payment_penalty', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
