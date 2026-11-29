<?php

use App\Modules\Subscriptions\Models\PlatformBillingSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('platform_billing_settings')) {
            return;
        }

        DB::table('platform_billing_settings')
            ->where('legal_entity_name', 'Businzo Technologies (Unregistered)')
            ->update([
                'legal_entity_name' => 'Businzo Technologies (Partnership)',
                'updated_at' => now(),
            ]);

        DB::table('platform_billing_settings')
            ->whereIn('tax_note', [
                'No GST charged currently (Businzo Technologies is currently unregistered / below the GST threshold).',
                'No GST charged currently (Businzo Technologies is currently below the GST threshold).',
            ])
            ->update([
                'tax_note' => 'No GST charged currently (Businzo Technologies is a GST-unregistered partnership firm below the GST registration threshold).',
                'updated_at' => now(),
            ]);

        PlatformBillingSetting::flushCache();
    }

    public function down(): void
    {
        // Non-destructive sync migration.
    }
};
