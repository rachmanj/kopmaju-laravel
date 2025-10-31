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
        Schema::create('cash_drawer_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_drawer_session_id')->constrained('cash_drawer_sessions')->onDelete('cascade');
            $table->enum('transaction_type', ['sale', 'refund', 'withdrawal', 'deposit', 'adjustment', 'transfer', 'opening', 'closing']);
            $table->decimal('amount', 15, 2);
            $table->string('reference_type')->nullable(); // App\Models\Sale, App\Models\Refund, etc.
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('processed_by')->constrained('users')->onDelete('cascade');
            $table->timestamp('transaction_time');
            $table->timestamps();

            $table->index(['cash_drawer_session_id', 'transaction_type'], 'cdt_session_type_idx');
            $table->index(['reference_type', 'reference_id'], 'cdt_reference_idx');
            $table->index('transaction_time', 'cdt_time_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_drawer_transactions');
    }
};
