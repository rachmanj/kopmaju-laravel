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
        Schema::create('savings_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->unique();
            $table->foreignId('savings_account_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');  // Branch dimension for transactions
            $table->foreignId('member_id')->constrained()->onDelete('cascade');
            $table->foreignId('processed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('transaction_type', ['deposit', 'withdrawal', 'interest_credit', 'penalty', 'transfer_in', 'transfer_out', 'adjustment']);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_before', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'completed'])->default('pending');
            $table->enum('payment_method', ['cash', 'transfer', 'salary_deduction', 'other'])->default('cash');
            $table->string('reference_number')->nullable(); // External reference (bank transfer, etc.)
            $table->date('transaction_date');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['savings_account_id', 'transaction_date']);
            $table->index(['member_id', 'transaction_date']);
            $table->index(['branch_id', 'transaction_date']);
            $table->index(['transaction_type', 'status']);
            $table->index('transaction_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('savings_transactions');
    }
};
