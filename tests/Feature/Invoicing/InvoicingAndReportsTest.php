<?php

namespace Tests\Feature\Invoicing;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Invoicing\Jobs\ProcessOverdueInvoiceAlertsJob;
use App\Modules\Invoicing\Models\Invoice;
use App\Modules\Notifications\Notifications\InvoiceNotification;
use App\Modules\Pipeline\Models\Account;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Pipeline\Models\Pipeline;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Tenancy\Enums\TenantRole;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Models\BackgroundJobRun;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Tests\Support\WithTenancyHelpers;
use Tests\TestCase;

class InvoicingAndReportsTest extends TestCase
{
    use RefreshDatabase, WithTenancyHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SubscriptionPlanSeeder::class);
    }

    public function test_org_admin_can_create_manage_notify_export_and_report_invoices(): void
    {
        Notification::fake();

        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value, [
            'currency' => 'INR',
        ]);
        $rep = User::factory()->create();
        $this->addUserToOrg($org, $rep, TenantRole::SalesRep->value);

        $starter = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();
        Subscription::query()->create([
            'organization_id' => $org->id,
            'subscription_plan_id' => $starter->id,
            'status' => 'active',
            'base_amount_paise' => $starter->price_paise,
            'discount_paise' => 0,
            'initial_charge_paise' => $starter->price_paise,
            'currency' => 'INR',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        $this->withTenant($org);
        $pipeline = Pipeline::where('is_default', true)->firstOrFail();
        $openStage = $pipeline->stages()->where('category', 'open')->firstOrFail();

        $account = Account::create([
            'organization_id' => $org->id,
            'name' => 'Zenith Motors',
        ]);
        $contact = Contact::create([
            'organization_id' => $org->id,
            'account_id' => $account->id,
            'first_name' => 'Asha',
            'last_name' => 'Mehta',
            'email' => 'asha@zenith.test',
        ]);
        $deal = Deal::create([
            'organization_id' => $org->id,
            'pipeline_id' => $pipeline->id,
            'pipeline_stage_id' => $openStage->id,
            'account_id' => $account->id,
            'contact_id' => $contact->id,
            'assigned_user_id' => $admin->id,
            'title' => 'Zenith Annual Retainer',
            'amount' => 2500,
            'currency' => 'INR',
        ]);

        // Sales rep cannot access invoicing
        $this->actingAsOrgMember($rep, $org)
            ->get('/invoices')
            ->assertStatus(403);

        // Org Admin can view invoices page and create a client invoice
        $this->actingAsOrgMember($admin, $org)
            ->get('/invoices')
            ->assertOk()
            ->assertSee('Invoices &amp; Billing Tracking', false);

        $createRes = $this->actingAsOrgMember($admin, $org)
            ->postJson('/ajax/invoices', [
                'invoice_type' => 'client',
                'status' => 'issued',
                'deal_id' => $deal->id,
                'tax_rate_percent' => 18,
                'discount' => 100,
                'due_date' => now()->addDays(10)->toDateString(),
                'line_items' => [
                    ['description' => 'Onboarding & Retainer', 'quantity' => 1, 'unit_price' => 1100],
                ],
            ])
            ->assertStatus(201);

        $invoiceId = (int) $createRes->json('data.id');
        $this->assertSame(110000, (int) $createRes->json('data.subtotal_paise'));
        $this->assertSame(10000, (int) $createRes->json('data.discount_paise'));
        $this->assertSame(18000, (int) $createRes->json('data.tax_amount_paise'));
        $this->assertSame(118000, (int) $createRes->json('data.total_paise'));

        Notification::assertSentTo($admin, InvoiceNotification::class);

        // View printable invoice page
        $this->actingAsOrgMember($admin, $org)
            ->get("/invoices/{$invoiceId}")
            ->assertOk()
            ->assertSee($createRes->json('data.invoice_number'));

        // Mark paid
        $this->actingAsOrgMember($admin, $org)
            ->patchJson("/ajax/invoices/{$invoiceId}/mark-paid", ['payment_reference' => 'UTR-998877'])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.payment_reference', 'UTR-998877');

        // Reports page and invoicing + job_tracking report tabs
        $this->actingAsOrgMember($admin, $org)
            ->get('/reports')
            ->assertOk();

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/reports?type=invoicing')
            ->assertOk()
            ->assertJsonPath('data.kpis.paid_count', 1)
            ->assertJsonPath('data.kpis.paid_paise', 118000)
            ->assertJsonPath('data.kpis.tax_collected_paise', 18000);

        $this->actingAsOrgMember($admin, $org)
            ->get('/invoices/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAsOrgMember($admin, $org)
            ->get('/reports/export?type=invoices')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_tenant_isolation_blocks_cross_org_invoice_access(): void
    {
        ['organization' => $orgA, 'user' => $adminA] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        ['organization' => $orgB] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);

        $invoiceB = Invoice::withoutGlobalScope(OrganizationScope::class)->create([
            'organization_id' => $orgB->id,
            'invoice_number' => 'INV-2026-99001',
            'invoice_type' => 'client',
            'status' => 'issued',
            'issue_date' => now()->toDateString(),
            'currency' => 'INR',
            'subtotal_paise' => 50000,
            'total_paise' => 50000,
            'buyer_name' => 'Org B Client',
        ]);

        $this->actingAsOrgMember($adminA, $orgA)
            ->getJson("/ajax/invoices/{$invoiceB->id}")
            ->assertStatus(404);
    }

    public function test_subscription_checkout_verification_generates_invoice_via_background_job(): void
    {
        Config::set('services.razorpay.key_id', 'rzp_test_key');
        Config::set('services.razorpay.key_secret', 'rzp_test_secret');

        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $starter = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();

        $sub = Subscription::query()->create([
            'organization_id' => $org->id,
            'subscription_plan_id' => $starter->id,
            'status' => 'pending_payment',
            'razorpay_subscription_id' => 'sub_inv_test_123',
            'base_amount_paise' => $starter->price_paise,
            'discount_paise' => 0,
            'tax_rate_percent' => 18,
            'tax_amount_paise' => (int) round($starter->price_paise * 0.18),
            'initial_charge_paise' => (int) round($starter->price_paise * 1.18),
            'currency' => 'INR',
        ]);

        $paymentId = 'pay_inv_test_456';
        $sig = hash_hmac('sha256', "{$paymentId}|sub_inv_test_123", 'rzp_test_secret');

        $this->actingAsOrgMember($admin, $org)
            ->postJson('/ajax/subscription/verify', [
                'local_subscription_id' => $sub->id,
                'razorpay_payment_id' => $paymentId,
                'razorpay_subscription_id' => 'sub_inv_test_123',
                'razorpay_signature' => $sig,
            ])
            ->assertOk();

        $invoice = Invoice::withoutGlobalScope(OrganizationScope::class)
            ->where('subscription_id', $sub->id)
            ->first();

        $this->assertNotNull($invoice);
        $this->assertSame('subscription', $invoice->invoice_type);
        $this->assertSame('paid', $invoice->status);
        $this->assertSame($paymentId, $invoice->payment_reference);

        $this->assertDatabaseHas('background_job_runs', [
            'organization_id' => $org->id,
            'job_name' => 'invoice_generation',
            'status' => 'completed',
            'invoices_generated' => 1,
        ]);
    }

    public function test_overdue_invoice_background_job_marks_overdue_and_notifies_idempotently(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);

        $overdueInv = Invoice::withoutGlobalScope(OrganizationScope::class)->create([
            'organization_id' => $org->id,
            'invoice_number' => 'INV-2026-88001',
            'invoice_type' => 'client',
            'status' => 'issued',
            'issue_date' => now()->subDays(20)->toDateString(),
            'due_date' => now()->subDays(5)->toDateString(),
            'currency' => 'INR',
            'subtotal_paise' => 100000,
            'total_paise' => 100000,
            'buyer_name' => 'Late Payer Ltd',
        ]);

        Artisan::call('crm:process-overdue-invoices', ['--sync' => true]);

        $overdueInv->refresh();
        $this->assertSame('overdue', $overdueInv->status);
        $this->assertNotNull($overdueInv->overdue_alert_sent_at);

        $notifCount = $admin->notifications()
            ->where('type', InvoiceNotification::class)
            ->count();
        $this->assertSame(1, $notifCount);

        // Second run must not duplicate overdue notification
        ProcessOverdueInvoiceAlertsJob::dispatchSync($org->id);
        $this->assertSame(1, $admin->notifications()->where('type', InvoiceNotification::class)->count());
        $this->assertGreaterThanOrEqual(2, BackgroundJobRun::query()->where('job_name', 'overdue_invoice_alerts')->count());
    }

    public function test_superadmin_can_manage_platform_invoices_and_reports_while_org_admin_cannot(): void
    {
        $superadmin = User::factory()->create(['is_superadmin' => true]);
        ['organization' => $orgA, 'user' => $adminA] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        ['organization' => $orgB] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);

        // Org Admin is blocked from superadmin invoicing & reports
        $this->actingAsOrgMember($adminA, $orgA)
            ->get('/superadmin/invoices')
            ->assertStatus(403);
        $this->actingAsOrgMember($adminA, $orgA)
            ->get('/superadmin/reports')
            ->assertStatus(403);

        // Superadmin can access platform invoicing even without an active organization selected
        $this->actingAs($superadmin)
            ->get('/superadmin/invoices')
            ->assertOk()
            ->assertSee('Platform Invoicing (Superadmin)');

        $res = $this->actingAs($superadmin)
            ->postJson('/ajax/superadmin/invoices', [
                'organization_id' => $orgB->id,
                'invoice_type' => 'subscription',
                'status' => 'issued',
                'tax_rate_percent' => 18,
                'line_items' => [
                    ['description' => 'Enterprise Add-on', 'quantity' => 1, 'unit_price' => 2000],
                ],
            ])
            ->assertStatus(201);

        $invId = (int) $res->json('data.id');

        $this->actingAs($superadmin)
            ->getJson('/ajax/superadmin/invoices')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($superadmin)
            ->get("/superadmin/invoices/{$invId}")
            ->assertOk();

        $this->actingAs($superadmin)
            ->get('/superadmin/reports')
            ->assertOk()
            ->assertSee('Platform Reports &amp; Background Job Tracking', false);

        $this->actingAs($superadmin)
            ->getJson('/ajax/superadmin/reports')
            ->assertOk()
            ->assertJsonPath('summary.kpis.total_invoices', 1);

        $this->actingAs($superadmin)
            ->get('/superadmin/invoices/export')
            ->assertOk();

        $this->actingAs($superadmin)
            ->get('/superadmin/reports/export')
            ->assertOk();
    }
}
