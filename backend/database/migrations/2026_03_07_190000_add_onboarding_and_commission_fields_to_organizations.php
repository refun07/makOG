<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('business_name')->nullable()->after('name');
            $table->string('contact_name')->nullable()->after('timezone');
            $table->string('contact_email')->nullable()->after('contact_name');
            $table->string('contact_phone')->nullable()->after('contact_email');
            $table->string('website_url')->nullable()->after('contact_phone');
            $table->text('business_address')->nullable()->after('website_url');
            $table->decimal('platform_fee_percent', 5, 2)->default(2.00)->after('webhook_secret');
            $table->decimal('gateway_fee_percent', 5, 2)->default(1.50)->after('platform_fee_percent');
            $table->string('onboarding_status')->default('pending')->index()->after('gateway_fee_percent');
            $table->timestamp('onboarding_completed_at')->nullable()->after('onboarding_status');
            $table->text('commission_notes')->nullable()->after('onboarding_completed_at');
        });

        DB::table('organizations')->update([
            'onboarding_status' => 'completed',
            'onboarding_completed_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn([
                'business_name',
                'contact_name',
                'contact_email',
                'contact_phone',
                'website_url',
                'business_address',
                'platform_fee_percent',
                'gateway_fee_percent',
                'onboarding_status',
                'onboarding_completed_at',
                'commission_notes',
            ]);
        });
    }
};

