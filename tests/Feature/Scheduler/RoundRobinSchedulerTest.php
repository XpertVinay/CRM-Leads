<?php

namespace Tests\Feature\Scheduler;

use App\Models\User;
use App\Modules\Leads\Models\Lead;
use App\Modules\Notifications\Notifications\AssignmentBatchDigestNotification;
use App\Modules\Notifications\Notifications\DealClosingAssignedNotification;
use App\Modules\Notifications\Notifications\DealClosingReminderNotification;
use App\Modules\Notifications\Notifications\LeadAssignedNotification;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Pipeline\Models\Pipeline;
use App\Modules\Pipeline\Models\PipelineStage;
use App\Modules\Scheduler\Jobs\ProcessDealAssignmentChunkJob;
use App\Modules\Scheduler\Jobs\ProcessLeadAssignmentChunkJob;
use App\Modules\Scheduler\Jobs\RunSchedulerCoordinatorJob;
use App\Modules\Scheduler\Models\SchedulerConfig;
use App\Modules\Tenancy\Enums\TenantRole;
use App\Modules\Tracking\Models\BackgroundJobRun;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Support\WithTenancyHelpers;
use Tests\TestCase;

class RoundRobinSchedulerTest extends TestCase
{
    use RefreshDatabase, WithTenancyHelpers;

    public function test_round_robin_assigns_leads_and_deals_to_available_members_skipping_unavailable_and_readonly(): void
    {
        Notification::fake();

        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $rep1 = User::factory()->create();
        $rep2 = User::factory()->create();
        $oooRep = User::factory()->create();
        $readOnly = User::factory()->create();

        $this->addUserToOrg($org, $rep1, TenantRole::SalesRep->value);
        $this->addUserToOrg($org, $rep2, TenantRole::SalesRep->value);
        $this->addUserToOrg($org, $oooRep, TenantRole::SalesRep->value);
        $this->addUserToOrg($org, $readOnly, TenantRole::ReadOnly->value);

        DB::table('organization_user')
            ->where('organization_id', $org->id)
            ->where('user_id', $oooRep->id)
            ->update([
                'is_available_for_assignment' => false,
                'availability_status' => 'ooo',
            ]);

        SchedulerConfig::forOrganization($org->id)->update([
            'is_enabled' => true,
            'assign_leads' => true,
            'assign_deals' => true,
            'digest_threshold' => 5,
        ]);

        $this->withTenant($org);

        // Create 4 unassigned leads
        $leads = [];
        for ($i = 1; $i <= 4; $i++) {
            $leads[] = Lead::create([
                'organization_id' => $org->id,
                'type' => 'B2B',
                'status' => 'new',
                'first_name' => "Lead{$i}",
                'last_name' => 'Test',
                'phone' => "+91980000000{$i}",
            ]);
        }

        // Create pipeline, stage, contact, and 2 unassigned open deals
        $pipeline = Pipeline::create([
            'organization_id' => $org->id,
            'name' => 'Sales',
            'is_default' => true,
        ]);
        $stage = PipelineStage::create([
            'pipeline_id' => $pipeline->id,
            'name' => 'Negotiation',
            'position' => 1,
            'category' => 'open',
        ]);
        $contact = Contact::create([
            'organization_id' => $org->id,
            'first_name' => 'Priya',
            'last_name' => 'Nair',
            'email' => 'priya@example.com',
        ]);

        $deal1 = Deal::create([
            'organization_id' => $org->id,
            'pipeline_id' => $pipeline->id,
            'pipeline_stage_id' => $stage->id,
            'contact_id' => $contact->id,
            'title' => 'Enterprise Deal 1',
            'amount' => 50000,
            'expected_close_date' => now('UTC')->addHours(24)->toDateString(),
            'stage_entered_at' => now('UTC'),
        ]);
        $deal2 = Deal::create([
            'organization_id' => $org->id,
            'pipeline_id' => $pipeline->id,
            'pipeline_stage_id' => $stage->id,
            'contact_id' => $contact->id,
            'title' => 'Enterprise Deal 2',
            'amount' => 75000,
            'expected_close_date' => now('UTC')->addDays(10)->toDateString(),
            'stage_entered_at' => now('UTC'),
        ]);

        $exit = Artisan::call('crm:run-assignment-scheduler', ['--org' => $org->id, '--sync' => true]);
        $this->assertSame(0, $exit);

        // Verify even round-robin across rep1 and rep2 (2 leads each), none to oooRep or readOnly
        $rep1Leads = Lead::withoutGlobalScopes()->where('organization_id', $org->id)->where('assigned_user_id', $rep1->id)->count();
        $rep2Leads = Lead::withoutGlobalScopes()->where('organization_id', $org->id)->where('assigned_user_id', $rep2->id)->count();
        $oooLeads = Lead::withoutGlobalScopes()->where('organization_id', $org->id)->where('assigned_user_id', $oooRep->id)->count();
        $roLeads = Lead::withoutGlobalScopes()->where('organization_id', $org->id)->where('assigned_user_id', $readOnly->id)->count();

        $this->assertSame(2, $rep1Leads);
        $this->assertSame(2, $rep2Leads);
        $this->assertSame(0, $oooLeads);
        $this->assertSame(0, $roLeads);

        // Verify deals assigned 1 each to rep1 and rep2
        $deal1->refresh();
        $deal2->refresh();
        $this->assertNotNull($deal1->assigned_user_id);
        $this->assertNotNull($deal2->assigned_user_id);
        $this->assertNotSame($deal1->assigned_user_id, $deal2->assigned_user_id);

        // Deal1 is within 48h closing window so closing reminder should be flagged & sent
        $this->assertNotNull($deal1->closing_alert_sent_at);
        $this->assertNull($deal2->closing_alert_sent_at);

        Notification::assertSentTo($rep1, LeadAssignedNotification::class, 2);
        Notification::assertSentTo($rep2, LeadAssignedNotification::class, 2);
        Notification::assertSentTo($rep1, DealClosingAssignedNotification::class, 1);
        Notification::assertSentTo($rep2, DealClosingAssignedNotification::class, 1);

        $closingOwner = (int) $deal1->assigned_user_id === $rep1->id ? $rep1 : $rep2;
        Notification::assertSentTo($closingOwner, DealClosingReminderNotification::class, 1);

        // BackgroundJobRun recorded
        $run = BackgroundJobRun::query()->where('organization_id', $org->id)->latest('id')->first();
        $this->assertNotNull($run);
        $this->assertSame('completed', $run->status);
        $this->assertSame(6, $run->records_processed);

        // Second run should be idempotent for closing reminders
        Notification::fake();
        Artisan::call('crm:run-assignment-scheduler', ['--org' => $org->id, '--sync' => true]);
        Notification::assertNothingSent();
    }

    public function test_capacity_limit_and_high_performance_digest_consolidation(): void
    {
        Notification::fake();

        ['organization' => $org] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $rep1 = User::factory()->create();
        $rep2 = User::factory()->create();

        $this->addUserToOrg($org, $rep1, TenantRole::SalesRep->value);
        $this->addUserToOrg($org, $rep2, TenantRole::SalesRep->value);

        // Cap rep1 at max 2 active leads
        DB::table('organization_user')
            ->where('organization_id', $org->id)
            ->where('user_id', $rep1->id)
            ->update(['max_active_leads' => 2]);

        SchedulerConfig::forOrganization($org->id)->update([
            'is_enabled' => true,
            'assign_leads' => true,
            'assign_deals' => false,
            'digest_threshold' => 2,
        ]);

        $this->withTenant($org);

        for ($i = 1; $i <= 7; $i++) {
            Lead::create([
                'organization_id' => $org->id,
                'type' => 'B2C',
                'status' => 'new',
                'first_name' => "Bulk{$i}",
                'last_name' => 'Lead',
                'phone' => "+91981111110{$i}",
            ]);
        }

        Artisan::call('crm:run-assignment-scheduler', ['--org' => $org->id, '--sync' => true]);

        $rep1Count = Lead::withoutGlobalScopes()->where('organization_id', $org->id)->where('assigned_user_id', $rep1->id)->count();
        $rep2Count = Lead::withoutGlobalScopes()->where('organization_id', $org->id)->where('assigned_user_id', $rep2->id)->count();

        // rep1 capped at 2, rep2 gets remaining 5
        $this->assertSame(2, $rep1Count);
        $this->assertSame(5, $rep2Count);

        // rep1 <= threshold (2): gets 2 individual LeadAssignedNotification
        Notification::assertSentTo($rep1, LeadAssignedNotification::class, 2);
        Notification::assertNotSentTo($rep1, AssignmentBatchDigestNotification::class);

        // rep2 > threshold (5 > 2): gets 1 consolidated digest email + 5 bulk DB notification rows
        Notification::assertSentTo($rep2, AssignmentBatchDigestNotification::class, 1);
        Notification::assertNotSentTo($rep2, LeadAssignedNotification::class);

        $this->assertSame(5, DB::table('notifications')->where('notifiable_id', $rep2->id)->count());
    }

    public function test_async_coordinator_fans_out_chunked_jobs_to_scheduler_queue(): void
    {
        Queue::fake();

        ['organization' => $org] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $rep = User::factory()->create();
        $this->addUserToOrg($org, $rep, TenantRole::SalesRep->value);

        SchedulerConfig::forOrganization($org->id)->update([
            'is_enabled' => true,
            'assign_leads' => true,
            'assign_deals' => true,
            'batch_size' => 10,
        ]);

        $this->withTenant($org);

        for ($i = 1; $i <= 15; $i++) {
            Lead::create([
                'organization_id' => $org->id,
                'type' => 'B2B',
                'status' => 'new',
                'first_name' => "Queue{$i}",
                'last_name' => 'Lead',
                'phone' => "+9198222222" . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }

        $coordinator = new RunSchedulerCoordinatorJob(
            organizationId: $org->id,
            runInline: false,
        );
        app()->call([$coordinator, 'handle']);

        Queue::assertPushedOn(
            (string) config('scheduler.queues.scheduler', 'scheduler'),
            ProcessLeadAssignmentChunkJob::class
        );
        Queue::assertPushed(ProcessLeadAssignmentChunkJob::class, 2);
        Queue::assertNotPushed(ProcessDealAssignmentChunkJob::class);
    }

    public function test_scheduler_endpoints_enforce_rbac_and_update_config_and_availability(): void
    {
        $this->seed(RbacSeeder::class);

        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $rep = User::factory()->create();
        $this->addUserToOrg($org, $rep, TenantRole::SalesRep->value);

        // SalesRep cannot access scheduler management
        $this->actingAs($rep)
            ->withSession(['active_organization_id' => $org->id])
            ->get('/scheduler')
            ->assertForbidden();

        // OrgAdmin can view, update config, and update member availability
        $this->actingAs($admin)
            ->withSession(['active_organization_id' => $org->id])
            ->get('/scheduler')
            ->assertOk();

        $this->actingAs($admin)
            ->withSession(['active_organization_id' => $org->id])
            ->putJson('/ajax/scheduler/config', [
                'is_enabled' => true,
                'assign_leads' => true,
                'assign_deals' => true,
                'deal_closing_alert_enabled' => true,
                'deal_closing_window_hours' => 24,
                'batch_size' => 50,
                'max_assignments_per_run' => 500,
                'digest_threshold' => 4,
                'mail_rate_limit_per_minute' => 120,
            ])
            ->assertOk();

        $this->assertDatabaseHas('scheduler_configs', [
            'organization_id' => $org->id,
            'is_enabled' => true,
            'batch_size' => 50,
            'digest_threshold' => 4,
        ]);

        $this->actingAs($admin)
            ->withSession(['active_organization_id' => $org->id])
            ->patchJson("/ajax/scheduler/members/{$rep->id}/availability", [
                'is_available_for_assignment' => false,
                'availability_status' => 'ooo',
                'max_active_leads' => 10,
                'max_active_deals' => 5,
            ])
            ->assertOk();

        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $org->id,
            'user_id' => $rep->id,
            'is_available_for_assignment' => false,
            'availability_status' => 'ooo',
            'max_active_leads' => 10,
            'max_active_deals' => 5,
        ]);
    }
}
