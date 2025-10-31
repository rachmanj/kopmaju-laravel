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
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_code')->unique();
            $table->string('account_name');
            $table->text('description')->nullable();
            $table->enum('account_type', [
                'asset',
                'liability',
                'equity',
                'revenue',
                'expense'
            ]);
            $table->enum('account_subtype', [
                // Assets
                'current_asset',
                'fixed_asset',
                'other_asset',
                // Liabilities
                'current_liability',
                'long_term_liability',
                'other_liability',
                // Equity
                'member_equity',
                'retained_earnings',
                'other_equity',
                // Revenue
                'operating_revenue',
                'non_operating_revenue',
                'other_revenue',
                // Expenses
                'operating_expense',
                'non_operating_expense',
                'other_expense'
            ]);
            $table->enum('normal_balance', ['debit', 'credit']);
            $table->foreignId('parent_account_id')->nullable()->constrained('chart_of_accounts')->onDelete('cascade');
            // REMOVED: $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system_account')->default(false); // System-generated accounts
            $table->text('notes')->nullable();
            $table->timestamps();

            // REMOVED: $table->index(['account_code', 'branch_id']);
            // REMOVED: $table->index(['account_type', 'branch_id']);
            $table->index(['parent_account_id']);
            $table->index(['is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chart_of_accounts');
    }
};
