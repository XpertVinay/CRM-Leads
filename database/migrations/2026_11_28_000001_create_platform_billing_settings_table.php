<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_billing_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('brand_name', 120)->default('RELXCRM');
            $table->string('domain', 120)->default('relxcrm.com');
            $table->string('legal_entity_name', 191)->default('Businzo Technologies (Unregistered)');
            $table->string('support_email', 191)->default('support@relxcrm.com');
            $table->string('support_hours', 120)->default('Mon–Sat, 10:00 AM – 7:00 PM IST');
            $table->boolean('gst_enabled')->default(false);
            $table->string('gst_number', 32)->nullable();
            $table->decimal('gst_rate_percent', 5, 2)->default(0);
            $table->string('tax_label', 30)->default('GST');
            $table->string('tax_note', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->decimal('tax_rate_percent', 5, 2)->default(0)->after('discount_paise');
            $table->unsignedBigInteger('tax_amount_paise')->default(0)->after('tax_rate_percent');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['tax_rate_percent', 'tax_amount_paise']);
        });

        Schema::dropIfExists('platform_billing_settings');
    }
};
