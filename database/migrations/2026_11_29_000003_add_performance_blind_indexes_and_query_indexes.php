<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('leads') && ! Schema::hasColumn('leads', 'phone_tail_hash')) {
            Schema::table('leads', function (Blueprint $table): void {
                $table->char('phone_tail_hash', 64)->nullable()->after('phone_hash');
                $table->index(['organization_id', 'phone_tail_hash'], 'idx_lead_org_phone_tail_hash');
                $table->index(['organization_id', 'created_at'], 'idx_lead_org_created_at');
                $table->index(['organization_id', 'converted_deal_id'], 'idx_lead_org_converted_deal');
            });
        }

        if (Schema::hasTable('accounts') && ! Schema::hasColumn('accounts', 'name_hash')) {
            Schema::table('accounts', function (Blueprint $table): void {
                $table->char('name_hash', 64)->nullable()->after('name');
                $table->index(['organization_id', 'name_hash'], 'idx_account_org_name_hash');
            });
        }

        if (Schema::hasTable('deals') && ! Schema::hasIndex('deals', 'idx_deal_org_pipe_stage')) {
            Schema::table('deals', function (Blueprint $table): void {
                $table->index(['organization_id', 'pipeline_id', 'pipeline_stage_id'], 'idx_deal_org_pipe_stage');
            });
        }

        if (Schema::hasTable('follow_ups') && ! Schema::hasIndex('follow_ups', 'idx_fu_org_status_due')) {
            Schema::table('follow_ups', function (Blueprint $table): void {
                $table->index(['organization_id', 'status', 'due_at'], 'idx_fu_org_status_due');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('leads') && Schema::hasColumn('leads', 'phone_tail_hash')) {
            Schema::table('leads', function (Blueprint $table): void {
                $table->dropIndex('idx_lead_org_phone_tail_hash');
                $table->dropIndex('idx_lead_org_created_at');
                $table->dropIndex('idx_lead_org_converted_deal');
                $table->dropColumn('phone_tail_hash');
            });
        }

        if (Schema::hasTable('accounts') && Schema::hasColumn('accounts', 'name_hash')) {
            Schema::table('accounts', function (Blueprint $table): void {
                $table->dropIndex('idx_account_org_name_hash');
                $table->dropColumn('name_hash');
            });
        }

        if (Schema::hasTable('deals') && Schema::hasIndex('deals', 'idx_deal_org_pipe_stage')) {
            Schema::table('deals', function (Blueprint $table): void {
                $table->dropIndex('idx_deal_org_pipe_stage');
            });
        }

        if (Schema::hasTable('follow_ups') && Schema::hasIndex('follow_ups', 'idx_fu_org_status_due')) {
            Schema::table('follow_ups', function (Blueprint $table): void {
                $table->dropIndex('idx_fu_org_status_due');
            });
        }
    }
};
