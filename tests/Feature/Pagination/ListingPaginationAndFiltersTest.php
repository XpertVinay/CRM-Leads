<?php

namespace Tests\Feature\Pagination;

use App\Models\User;
use App\Modules\Campaigns\Models\Campaign;
use App\Modules\Compliance\Models\AuditLog;
use App\Modules\FollowUps\Models\FollowUp;
use App\Modules\Invoicing\Models\Invoice;
use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Account;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Pipeline\Models\Pipeline;
use App\Modules\Pipeline\Models\PipelineStage;
use App\Modules\Subscriptions\Models\Coupon;
use App\Modules\Tenancy\Enums\TenantRole;
use App\Modules\Tracking\Models\TrackingLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\WithTenancyHelpers;
use Tests\TestCase;

class ListingPaginationAndFiltersTest extends TestCase
{
    use RefreshDatabase, WithTenancyHelpers;

    public function test_accounts_contacts_deals_and_follow_ups_are_paginated_and_filtered(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);

        for ($i = 1; $i <= 4; $i++) {
            $acc = Account::create([
                'organization_id' => $org->id,
                'name' => 'Account ' . $i,
                'industry' => $i <= 2 ? 'SaaS' : 'Healthcare',
            ]);
            $contact = Contact::create([
                'organization_id' => $org->id,
                'account_id' => $acc->id,
                'first_name' => 'Contact' . $i,
                'last_name' => 'User',
                'email' => "contact{$i}@example.test",
            ]);
            $pipeline = Pipeline::first() ?? Pipeline::create(['organization_id' => $org->id, 'name' => 'Default', 'is_default' => true]);
            $stage = PipelineStage::where('pipeline_id', $pipeline->id)->first()
                ?? PipelineStage::create(['pipeline_id' => $pipeline->id, 'name' => 'New', 'order_index' => 0, 'category' => 'open']);

            Deal::create([
                'organization_id' => $org->id,
                'pipeline_id' => $pipeline->id,
                'pipeline_stage_id' => $stage->id,
                'contact_id' => $contact->id,
                'account_id' => $acc->id,
                'assigned_user_id' => $admin->id,
                'title' => $i <= 2 ? 'Enterprise Deal ' . $i : 'SMB Deal ' . $i,
                'amount' => 1000 * $i,
                'currency' => 'INR',
            ]);

            $lead = Lead::create([
                'organization_id' => $org->id,
                'type' => 'B2B',
                'first_name' => 'Lead' . $i,
                'status' => 'new',
                'source' => 'web',
            ]);

            FollowUp::create([
                'organization_id' => $org->id,
                'lead_id' => $lead->id,
                'assigned_user_id' => $admin->id,
                'type' => $i <= 2 ? 'call' : 'email',
                'status' => 'pending',
                'due_at' => now()->addDays($i),
            ]);
        }

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/accounts?per_page=2&page=1&industry=SaaS')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1);

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/contacts?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2);

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/deals?per_page=1&page=1&search=Enterprise')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2);

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/follow-ups?per_page=1&page=1&type=call')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_campaigns_tracking_links_and_invoices_are_paginated_and_filtered(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);

        for ($i = 1; $i <= 3; $i++) {
            $campaign = Campaign::create([
                'organization_id' => $org->id,
                'created_by' => $admin->id,
                'name' => 'Campaign ' . $i,
                'type' => $i === 1 ? 'whatsapp' : 'paid_ads',
                'platform' => 'google_ads',
                'status' => 'active',
            ]);

            TrackingLink::create([
                'organization_id' => $org->id,
                'campaign_id' => $campaign->id,
                'name' => 'Link ' . $i,
                'code' => 'CODE' . $i . uniqid(),
                'destination_url' => 'https://example.test/' . $i,
                'channel' => 'google_ads',
            ]);

            Invoice::create([
                'organization_id' => $org->id,
                'invoice_number' => 'INV-' . $i . '-' . uniqid(),
                'invoice_type' => 'sales',
                'status' => 'issued',
                'buyer_name' => 'Buyer ' . $i,
                'currency' => 'INR',
                'issue_date' => now()->subDays($i)->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'subtotal_paise' => 10000,
                'tax_amount_paise' => 1800,
                'total_paise' => 11800,
            ]);
        }

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/campaigns?per_page=2&page=1&type=paid_ads')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/tracking-links?per_page=2&page=1&search=Link')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/invoices?per_page=2&page=1&invoice_type=sales&date_from=' . now()->subDays(2)->toDateString())
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_audit_logs_and_coupons_are_paginated_and_filtered(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $superadmin = User::factory()->create(['is_superadmin' => true]);

        for ($i = 1; $i <= 3; $i++) {
            AuditLog::create([
                'organization_id' => $org->id,
                'user_id' => $admin->id,
                'action' => $i === 1 ? 'lead.exported' : 'contact.updated',
                'auditable_type' => 'lead',
                'auditable_id' => $i,
            ]);

            Coupon::create([
                'code' => 'SAVE' . $i . '0',
                'discount_type' => 'percentage',
                'discount_value' => 10,
                'is_active' => $i <= 2,
                'created_by' => $superadmin->id,
            ]);
        }

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/audit-logs?per_page=1&page=1&action=contact.updated')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2);

        $this->actingAs($superadmin)
            ->withSession(['active_organization_id' => $org->id, 'locale_selected' => true])
            ->getJson('/ajax/coupons?per_page=1&page=1&status=active')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2);
    }
}
