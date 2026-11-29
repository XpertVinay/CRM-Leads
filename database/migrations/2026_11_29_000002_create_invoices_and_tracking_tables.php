<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('background_job_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')
                ->nullable()
                ->constrained('organizations')
                ->cascadeOnDelete();
            $table->foreignId('triggered_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('job_name', 120);
            $table->string('job_class', 191);
            $table->string('queue', 64)->default('default');
            $table->string('status', 32)->default('queued');
            $table->unsignedInteger('records_processed')->default(0);
            $table->unsignedInteger('alerts_sent')->default(0);
            $table->unsignedInteger('invoices_generated')->default(0);
            $table->json('summary')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'job_name', 'created_at'], 'idx_bg_jobs_org_name_created');
            $table->index(['status', 'created_at'], 'idx_bg_jobs_status_created');
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnDelete();
            $table->foreignId('subscription_id')
                ->nullable()
                ->constrained('subscriptions')
                ->nullOnDelete();
            $table->foreignId('deal_id')
                ->nullable()
                ->constrained('deals')
                ->nullOnDelete();
            $table->foreignId('account_id')
                ->nullable()
                ->constrained('accounts')
                ->nullOnDelete();
            $table->foreignId('contact_id')
                ->nullable()
                ->constrained('contacts')
                ->nullOnDelete();
            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('invoice_number', 64)->unique();
            $table->string('invoice_type', 32)->default('subscription');
            $table->string('status', 32)->default('issued');
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->char('currency', 3)->default('INR');
            $table->unsignedBigInteger('subtotal_paise')->default(0);
            $table->unsignedBigInteger('discount_paise')->default(0);
            $table->string('tax_label', 32)->default('GST');
            $table->decimal('tax_rate_percent', 5, 2)->default(0);
            $table->unsignedBigInteger('tax_amount_paise')->default(0);
            $table->unsignedBigInteger('total_paise')->default(0);
            $table->string('gst_number', 64)->nullable();
            $table->string('seller_name', 191)->nullable();
            $table->string('seller_email', 191)->nullable();
            $table->string('buyer_name', 191)->nullable();
            $table->string('buyer_email', 191)->nullable();
            $table->string('payment_reference', 120)->nullable();
            $table->json('line_items')->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('overdue_alert_sent_at')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'issue_date'], 'idx_inv_org_status_issue');
            $table->index(['invoice_type', 'status'], 'idx_inv_type_status');
            $table->index(['due_date', 'status'], 'idx_inv_due_status');
        });

        Schema::table('follow_ups', function (Blueprint $table): void {
            $table->timestamp('due_alert_sent_at')->nullable()->after('outcome');
            $table->timestamp('overdue_alert_sent_at')->nullable()->after('due_alert_sent_at');
            $table->timestamp('last_alerted_at')->nullable()->after('overdue_alert_sent_at');
            $table->unsignedInteger('alert_count')->default(0)->after('last_alerted_at');
            $table->foreignId('last_job_run_id')
                ->nullable()
                ->after('alert_count')
                ->constrained('background_job_runs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('follow_ups', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('last_job_run_id');
            $table->dropColumn([
                'due_alert_sent_at',
                'overdue_alert_sent_at',
                'last_alerted_at',
                'alert_count',
            ]);
        });

        Schema::dropIfExists('invoices');
        Schema::dropIfExists('background_job_runs');
    }
};
