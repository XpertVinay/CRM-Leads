<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Modules\Analytics\Services\DashboardMetricsService;
use App\Modules\Compliance\Models\AuditLog;
use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Pipeline\Models\Pipeline;
use App\Modules\Pipeline\Models\PipelineStage;
use App\Modules\Tenancy\Enums\TenantRole;
use App\Modules\Tracking\Models\Touchpoint;
use App\Modules\Tracking\Models\TrackingLink;
use App\Modules\Tracking\Services\AttributionCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\WithTenancyHelpers;
use Tests\TestCase;

class HardeningAndScaleRegressionTest extends TestCase
{
    use RefreshDatabase;
    use WithTenancyHelpers;

    public function test_dashboard_leads_by_employee_returns_decrypted_names_not_ciphertext(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $this->withTenant($org);

        Lead::create([
            'organization_id' => $org->id,
            'type' => 'B2C',
            'status' => 'new',
            'first_name' => 'LeadOne',
            'source' => 'direct',
            'assigned_user_id' => $admin->id,
        ]);

        Lead::create([
            'organization_id' => $org->id,
            'type' => 'B2C',
            'status' => 'new',
            'first_name' => 'LeadTwo',
            'source' => 'direct',
            'assigned_user_id' => null,
        ]);

        $metrics = app(DashboardMetricsService::class)->getMetrics($org);
        $labels = collect($metrics['charts']['leads_by_employee'])->pluck('label')->all();

        $this->assertContains($admin->name, $labels);
        $this->assertContains('Unassigned', $labels);
        foreach ($labels as $label) {
            $this->assertStringStartsNotWith('eyJ', $label);
        }
    }

    public function test_ajax_leads_enforces_default_pagination_and_security_headers(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $this->withTenant($org);

        for ($i = 1; $i <= 60; $i++) {
            Lead::create([
                'organization_id' => $org->id,
                'type' => 'B2C',
                'status' => 'new',
                'first_name' => "Lead{$i}",
                'source' => 'direct',
            ]);
        }

        $response = $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/leads')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertCount(50, $response->json('data'));
        $this->assertSame(60, $response->json('meta.total'));
        $this->assertSame(2, $response->json('meta.last_page'));
    }

    public function test_attribution_batch_matches_single_deal_attribution_in_constant_queries(): void
    {
        ['organization' => $org] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $this->withTenant($org);

        $pipeline = Pipeline::create(['organization_id' => $org->id, 'name' => 'Default', 'is_default' => true]);
        $wonStage = PipelineStage::create(['pipeline_id' => $pipeline->id, 'name' => 'Won', 'category' => 'won', 'order_index' => 1]);
        $contact = Contact::create(['organization_id' => $org->id, 'first_name' => 'Batch', 'phone' => '+919999988888']);
        $link1 = TrackingLink::create(['organization_id' => $org->id, 'name' => 'L1', 'code' => 'l1batch', 'destination_url' => 'https://example.com/1', 'channel' => 'web']);
        $link2 = TrackingLink::create(['organization_id' => $org->id, 'name' => 'L2', 'code' => 'l2batch', 'destination_url' => 'https://example.com/2', 'channel' => 'web']);

        $deals = collect();
        for ($i = 1; $i <= 5; $i++) {
            $deal = Deal::create([
                'organization_id' => $org->id,
                'pipeline_id' => $pipeline->id,
                'pipeline_stage_id' => $wonStage->id,
                'contact_id' => $contact->id,
                'title' => "Deal {$i}",
                'amount' => 100.01 + $i,
                'currency' => 'INR',
                'stage_entered_at' => now(),
                'closed_at' => now(),
            ]);

            Touchpoint::create([
                'organization_id' => $org->id,
                'tracking_link_id' => $link1->id,
                'deal_id' => $deal->id,
                'event_milestone' => 'lead_captured',
                'occurred_at' => now()->subDays(2),
            ]);
            Touchpoint::create([
                'organization_id' => $org->id,
                'tracking_link_id' => $link2->id,
                'deal_id' => $deal->id,
                'event_milestone' => 'conversation_qualified',
                'occurred_at' => now()->subDay(),
            ]);
            $deals->push($deal);
        }

        $service = app(AttributionCalculationService::class);
        foreach (AttributionCalculationService::MODELS as $model) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $batchResult = $service->attributeDealsBatch($deals, $model);
            $queryCount = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->assertLessThanOrEqual(4, $queryCount);
            foreach ($deals as $deal) {
                $this->assertSame($service->attributeDeal($deal, $model), $batchResult[$deal->id]);
            }
        }
    }

    public function test_audit_logs_are_append_only_even_for_superadmin(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $admin->forceFill(['is_superadmin' => true])->save();

        $log = AuditLog::create([
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'action' => 'immutable_entry',
        ]);

        $this->actingAsOrgMember($admin, $org)
            ->patchJson("/ajax/audit-logs/{$log->id}", ['action' => 'tampered'])
            ->assertStatus(404);

        $this->actingAsOrgMember($admin, $org)
            ->deleteJson("/ajax/audit-logs/{$log->id}")
            ->assertStatus(404);

        $this->assertSame('immutable_entry', $log->fresh()->action);
    }
}
