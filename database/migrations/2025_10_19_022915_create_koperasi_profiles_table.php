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
        Schema::create('koperasi_profiles', function (Blueprint $table) {
            $table->id();

            // Basic Information
            $table->string('name');
            $table->string('tagline')->nullable();
            $table->text('address');
            $table->string('city');
            $table->string('province');
            $table->string('postal_code', 10);

            // Contact Information
            $table->string('phone')->nullable();
            $table->string('fax')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();

            // Legal Information
            $table->string('registration_number')->nullable();
            $table->string('tax_id')->nullable(); // NPWP
            $table->string('legal_entity_type')->nullable();

            // Banking Information
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_account_name')->nullable();

            // Logo
            $table->string('logo_path')->nullable();

            // Additional Information
            $table->date('established_date')->nullable();
            $table->text('description')->nullable();
            $table->json('business_hours')->nullable(); // Store as JSON for flexibility

            // Metadata
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            // Ensure only one active profile
            $table->unique('is_active', 'unique_active_profile');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('koperasi_profiles');
    }
};
