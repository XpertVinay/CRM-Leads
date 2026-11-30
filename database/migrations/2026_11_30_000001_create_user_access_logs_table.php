<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_access_logs')) {
            Schema::create('user_access_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
                $table->string('user_name', 191)->nullable();
                $table->string('user_email', 191)->nullable();
                $table->string('user_role', 64)->nullable();

                // Event & Auth metadata
                $table->string('event_type', 40)->default('login')->index();
                $table->string('auth_method', 40)->default('web_session');
                $table->string('status', 24)->default('success')->index();
                $table->string('request_path', 255)->nullable();

                // Location information
                $table->string('ip_address', 45)->nullable()->index();
                $table->string('country', 100)->nullable();
                $table->string('country_code', 8)->nullable()->index();
                $table->string('region', 100)->nullable();
                $table->string('city', 120)->nullable()->index();
                $table->decimal('latitude', 9, 6)->nullable();
                $table->decimal('longitude', 9, 6)->nullable();
                $table->string('timezone', 64)->nullable();

                // Device information
                $table->string('device_type', 32)->default('Desktop')->index();
                $table->string('os', 64)->nullable()->index();
                $table->string('browser', 64)->nullable()->index();
                $table->text('user_agent')->nullable();

                // Identifiers
                $table->string('identifier_type', 40)->default('email')->index();
                $table->string('identifier_value', 191)->nullable()->index();
                $table->string('session_id', 128)->nullable();
                $table->string('device_fingerprint', 64)->nullable()->index();
                $table->string('ip_hash', 64)->nullable();

                $table->json('metadata')->nullable();
                $table->timestamp('accessed_at')->useCurrent()->index();

                $table->index(['organization_id', 'accessed_at'], 'idx_ual_org_accessed');
                $table->index(['country_code', 'device_type'], 'idx_ual_country_device');
                $table->index(['identifier_type', 'status'], 'idx_ual_ident_status');
            });
        }

        if (Schema::hasTable('rbac_menus')) {
            $exists = DB::table('rbac_menus')
                ->where('route_name', 'superadmin.access-heatmap.index')
                ->exists();

            if (! $exists) {
                DB::table('rbac_menus')->insert([
                    'label' => 'Access Heatmap',
                    'route_name' => 'superadmin.access-heatmap.index',
                    'route_pattern' => 'superadmin.access-heatmap.*',
                    'icon' => 'location_on',
                    'permission_slug' => null,
                    'section' => 'superadmin',
                    'superadmin_only' => true,
                    'requires_org' => false,
                    'sort_order' => 232,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rbac_menus')) {
            DB::table('rbac_menus')
                ->where('route_name', 'superadmin.access-heatmap.index')
                ->delete();
        }

        Schema::dropIfExists('user_access_logs');
    }
};
