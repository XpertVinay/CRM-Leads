<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table): void {
            if (! Schema::hasColumn('deals', 'closing_alert_sent_at')) {
                $table->timestamp('closing_alert_sent_at')
                    ->nullable()
                    ->after('is_stale');
            }
            if (! Schema::hasColumn('deals', 'last_assigned_at')) {
                $table->timestamp('last_assigned_at')
                    ->nullable()
                    ->after('closing_alert_sent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('deals', function (Blueprint $table): void {
            foreach (['last_assigned_at', 'closing_alert_sent_at'] as $col) {
                if (Schema::hasColumn('deals', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
