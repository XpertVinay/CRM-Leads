<?php

use App\Modules\Subscriptions\Models\SubscriptionPlan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->unsignedInteger('campaign_limit')->nullable()->after('user_limit');
            $table->unsignedInteger('tracking_link_limit')->nullable()->after('campaign_limit');
            $table->boolean('allow_csv_export')->default(true)->after('tracking_link_limit');
            $table->boolean('is_free')->default(false)->after('allow_csv_export');
            $table->string('badge_text', 60)->nullable()->after('is_free');
        });

        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('referral_code', 24)->nullable()->unique()->after('slug');
            $table->foreignId('referred_by_organization_id')
                ->nullable()
                ->after('referral_code')
                ->constrained('organizations')
                ->nullOnDelete();
            $table->unsignedInteger('bonus_lead_credits')->default(0)->after('referred_by_organization_id');
            $table->string('industry_vertical', 50)->nullable()->after('bonus_lead_credits');
            $table->string('team_size_band', 30)->nullable()->after('industry_vertical');
            $table->unsignedInteger('monthly_lead_goal')->nullable()->after('team_size_band');
            $table->json('primary_channels')->nullable()->after('monthly_lead_goal');
            $table->timestamp('enrichment_completed_at')->nullable()->after('primary_channels');
        });

        Schema::create('organization_referrals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('referrer_organization_id')
                ->constrained('organizations')
                ->cascadeOnDelete();
            $table->foreignId('referred_organization_id')
                ->unique()
                ->constrained('organizations')
                ->cascadeOnDelete();
            $table->foreignId('referrer_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('referral_code_used', 24);
            $table->string('status', 30)->default('registered');
            $table->unsignedInteger('bonus_leads_awarded')->default(0);
            $table->unsignedBigInteger('credit_paise_awarded')->default(0);
            $table->timestamp('qualified_at')->nullable();
            $table->timestamp('rewarded_at')->nullable();
            $table->timestamps();

            $table->index(['referrer_organization_id', 'status'], 'idx_org_referrals_referrer_status');
        });

        Schema::create('organization_quota_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnDelete();
            $table->string('period_key', 7);
            $table->unsignedTinyInteger('threshold_percent');
            $table->unsignedInteger('leads_count')->default(0);
            $table->unsignedInteger('lead_limit')->default(0);
            $table->timestamp('sent_at')->useCurrent();

            $table->unique(['organization_id', 'period_key', 'threshold_percent'], 'uq_org_quota_alert_period');
        });

        Schema::create('product_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('category', 40)->default('feature_request');
            $table->string('requested_channel', 60)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('message');
            $table->string('status', 30)->default('new');
            $table->timestamps();

            $table->index(['organization_id', 'created_at'], 'idx_product_feedback_org_created');
        });

        SubscriptionPlan::flushCache();
    }

    public function down(): void
    {
        Schema::dropIfExists('product_feedback');
        Schema::dropIfExists('organization_quota_alerts');
        Schema::dropIfExists('organization_referrals');

        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('referred_by_organization_id');
            $table->dropColumn([
                'referral_code',
                'bonus_lead_credits',
                'industry_vertical',
                'team_size_band',
                'monthly_lead_goal',
                'primary_channels',
                'enrichment_completed_at',
            ]);
        });

        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->dropColumn([
                'campaign_limit',
                'tracking_link_limit',
                'allow_csv_export',
                'is_free',
                'badge_text',
            ]);
        });

        SubscriptionPlan::flushCache();
    }
};
