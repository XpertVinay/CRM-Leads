<?php

use App\Modules\Tenancy\Services\RbacService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rbac_menus')) {
            return;
        }

        $exists = DB::table('rbac_menus')
            ->where('route_name', 'superadmin.plans.index')
            ->exists();

        if (! $exists) {
            DB::table('rbac_menus')->insert([
                'label' => 'Subscription Plans',
                'route_name' => 'superadmin.plans.index',
                'route_pattern' => 'superadmin.plans.*',
                'icon' => 'workspace_premium',
                'permission_slug' => null,
                'section' => 'superadmin',
                'superadmin_only' => true,
                'requires_org' => false,
                'sort_order' => 215,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            app(RbacService::class)->flushCache();
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('rbac_menus')) {
            return;
        }

        DB::table('rbac_menus')
            ->where('route_name', 'superadmin.plans.index')
            ->delete();

        app(RbacService::class)->flushCache();
    }
};
