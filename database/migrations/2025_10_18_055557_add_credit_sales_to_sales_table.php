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
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('credit_limit', 15, 2)->nullable()->after('change_amount');
            $table->date('credit_due_date')->nullable()->after('credit_limit');
            $table->enum('credit_status', ['pending', 'approved', 'rejected'])->nullable()->after('credit_due_date');
            $table->text('credit_notes')->nullable()->after('credit_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['credit_limit', 'credit_due_date', 'credit_status', 'credit_notes']);
        });
    }
};
