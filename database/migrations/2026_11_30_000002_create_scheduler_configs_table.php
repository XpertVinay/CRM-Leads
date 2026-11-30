<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduler_configs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->boolean('assign_leads')->default(true);
            $table->boolean('assign_deals')->default(true);
            $table->boolean('assign_closing_stage_deals')->default(false);
            $table->boolean('deal_closing_alert_enabled')->default(true);
            $table->unsignedInteger('deal_closing_window_hours')->default(48);
            $table->json('eligible_roles')->nullable();
            $table->unsignedInteger('batch_size')->default(100);
            $table->unsignedInteger('max_assignments_per_run')->default(1000);
            $table->unsignedInteger('digest_threshold')->default(3);
            $table->unsignedInteger('mail_rate_limit_per_minute')->default(60);
            $table->unsignedBigInteger('lead_rr_cursor_user_id')->nullable();
            $table->unsignedBigInteger('deal_rr_cursor_user_id')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();

            $table->unique('organization_id', 'uk_scheduler_configs_org');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduler_configs');
    }
};
