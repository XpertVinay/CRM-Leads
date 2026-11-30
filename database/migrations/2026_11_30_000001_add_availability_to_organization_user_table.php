<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_user', function (Blueprint $table): void {
            if (! Schema::hasColumn('organization_user', 'is_available_for_assignment')) {
                $table->boolean('is_available_for_assignment')
                    ->default(true)
                    ->after('role');
            }
            if (! Schema::hasColumn('organization_user', 'availability_status')) {
                $table->string('availability_status', 32)
                    ->default('available')
                    ->after('is_available_for_assignment');
            }
            if (! Schema::hasColumn('organization_user', 'max_active_leads')) {
                $table->unsignedInteger('max_active_leads')
                    ->nullable()
                    ->after('availability_status');
            }
            if (! Schema::hasColumn('organization_user', 'max_active_deals')) {
                $table->unsignedInteger('max_active_deals')
                    ->nullable()
                    ->after('max_active_leads');
            }
            if (! Schema::hasColumn('organization_user', 'last_lead_assigned_at')) {
                $table->timestamp('last_lead_assigned_at')
                    ->nullable()
                    ->after('max_active_deals');
            }
            if (! Schema::hasColumn('organization_user', 'last_deal_assigned_at')) {
                $table->timestamp('last_deal_assigned_at')
                    ->nullable()
                    ->after('last_lead_assigned_at');
            }

            $table->index(
                ['organization_id', 'is_available_for_assignment', 'availability_status'],
                'idx_ou_org_availability'
            );
        });
    }

    public function down(): void
    {
        Schema::table('organization_user', function (Blueprint $table): void {
            $table->dropIndex('idx_ou_org_availability');

            foreach ([
                'last_deal_assigned_at',
                'last_lead_assigned_at',
                'max_active_deals',
                'max_active_leads',
                'availability_status',
                'is_available_for_assignment',
            ] as $col) {
                if (Schema::hasColumn('organization_user', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
