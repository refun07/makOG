<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_kyc_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('business_type')->nullable();
            $table->string('business_category')->nullable();
            $table->string('trade_license_number')->nullable();
            $table->string('tin_number')->nullable();
            $table->string('national_id_number')->nullable();
            $table->string('authorized_signatory_name')->nullable();
            $table->string('authorized_signatory_designation')->nullable();
            $table->string('authorized_signatory_nid')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_branch')->nullable();
            $table->string('settlement_mobile')->nullable();
            $table->decimal('estimated_monthly_volume', 14, 2)->nullable();
            $table->decimal('expected_avg_ticket_size', 12, 2)->nullable();
            $table->string('website_or_social_url')->nullable();
            $table->json('documents')->nullable();
            $table->string('verification_status')->default('pending')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_kyc_profiles');
    }
};

