<?php

namespace Tests\Feature\FollowUps;

use App\Models\User;
use App\Modules\FollowUps\Jobs\ProcessFollowUpAlertsJob;
use App\Modules\FollowUps\Models\FollowUp;
use App\Modules\Leads\Models\Lead;
use App\Modules\Notifications\Notifications\FollowUpAlertNotification;
use App\Modules\Tenancy\Enums\TenantRole;
use App\Modules\Tracking\Models\BackgroundJobRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\Support\WithTenancyHelpers;
use Tests\TestCase;

class FollowUpAlertsAndBackgroundJobsTest extends TestCase
{
    use RefreshDatabase, WithTenancyHelpers;

    public function test_follow_up_alerts_command_and_background_job_notify_assignee_idempotently(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value, [
            'timezone' => 'UTC',
        ]);
        $rep = User::factory()->create();
        $this->addUserToOrg($org, $rep, TenantRole::SalesRep->value);

        $this->withTenant($org);

        $lead = Lead::create([
            'organization_id' => $org->id,
            'type' => 'B2B',
            'first_name' => 'Vikram',
            'last_name' => 'Desai',
            'phone' => '+919800112233',
            'assigned_user_id' => $rep->id,
        ]);

        // 1. Due soon (within 30 mins)
        $dueSoon = FollowUp::create([
            'organization_id' => $org->id,
            'lead_id' => $lead->id,
            'assigned_user_id' => $rep->id,
            'created_by_user_id' => $admin->id,
            'type' => 'call',
            'due_at' => now('UTC')->addMinutes(20),
            'status' => 'pending',
            'notes' => 'Confirm pricing proposal',
        ]);

        // 2. Already overdue
        $overdue = FollowUp::create([
            'organization_id' => $org->id,
            'lead_id' => $lead->id,
            'assigned_user_id' => $rep->id,
            'created_by_user_id' => $admin->id,
            'type' => 'whatsapp',
            'due_at' => now('UTC')->subHours(2),
            'status' => 'pending',
            'notes' => 'Send demo recording',
        ]);

        // 3. Far future (should not alert yet)
        $future = FollowUp::create([
            'organization_id' => $org->id,
            'lead_id' => $lead->id,
            'assigned_user_id' => $rep->id,
            'created_by_user_id' => $admin->id,
            'type' => 'meeting',
            'due_at' => now('UTC')->addDays(3),
            'status' => 'pending',
        ]);

        Artisan::call('crm:process-follow-up-alerts', ['--sync' => true, '--window' => 60]);

        $dueSoon->refresh();
        $overdue->refresh();
        $future->refresh();

        $this->assertNotNull($dueSoon->due_alert_sent_at);
        $this->assertNull($dueSoon->overdue_alert_sent_at);
        $this->assertSame(1, $dueSoon->alert_count);
        $this->assertNotNull($dueSoon->last_job_run_id);

        $this->assertNotNull($overdue->overdue_alert_sent_at);
        $this->assertSame(1, $overdue->alert_count);

        $this->assertNull($future->due_alert_sent_at);
        $this->assertNull($future->overdue_alert_sent_at);
        $this->assertSame(0, $future->alert_count);

        $this->assertSame(
            2,
            $rep->notifications()->where('type', FollowUpAlertNotification::class)->count()
        );

        $run = BackgroundJobRun::query()->findOrFail($dueSoon->last_job_run_id);
        $this->assertSame('follow_up_alerts', $run->job_name);
        $this->assertSame('completed', $run->status);
        $this->assertSame(2, $run->records_processed);
        $this->assertSame(2, $run->alerts_sent);

        // Repeat run must not duplicate due/overdue alerts
        ProcessFollowUpAlertsJob::dispatchSync($org->id, 60);
        $this->assertSame(
            2,
            $rep->notifications()->where('type', FollowUpAlertNotification::class)->count()
        );

        // Activity log recorded for follow_up_alert_sent
        $this->assertDatabaseHas('activities', [
            'organization_id' => $org->id,
            'action' => 'follow_up_alert_sent',
        ]);
    }

    public function test_database_queue_executes_follow_up_alert_job_and_ui_endpoints(): void
    {
        Config::set('queue.default', 'database');

        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value, [
            'timezone' => 'UTC',
        ]);
        $this->withTenant($org);

        $lead = Lead::create([
            'organization_id' => $org->id,
            'type' => 'B2C',
            'first_name' => 'Queued',
            'last_name' => 'Lead',
            'phone' => '+919911223344',
            'assigned_user_id' => $admin->id,
        ]);

        // Creating a follow-up due in 15 minutes queues SendFollowUpReminderJob on database queue
        $createRes = $this->actingAsOrgMember($admin, $org)
            ->postJson('/ajax/follow-ups', [
                'lead_id' => $lead->id,
                'assigned_user_id' => $admin->id,
                'type' => 'call',
                'due_at' => now('UTC')->addMinutes(15)->format('Y-m-d H:i:s'),
                'notes' => 'Immediate callback',
            ])
            ->assertStatus(201);

        $followUpId = (int) $createRes->json('data.id');
        $this->assertGreaterThanOrEqual(1, DB::table('jobs')->count());

        // Drain queued jobs
        Artisan::call('queue:work', [
            '--once' => false,
            '--stop-when-empty' => true,
        ]);

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(1, $admin->notifications()->where('type', FollowUpAlertNotification::class)->count());

        // Manual alert endpoint & job runs endpoint
        $this->actingAsOrgMember($admin, $org)
            ->postJson("/ajax/follow-ups/{$followUpId}/alert")
            ->assertStatus(202);

        $this->actingAsOrgMember($admin, $org)
            ->postJson('/ajax/follow-ups/alerts/run')
            ->assertStatus(202);

        Artisan::call('queue:work', ['--stop-when-empty' => true]);

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/follow-ups/job-runs')
            ->assertOk()
            ->assertJsonStructure(['data']);

        $this->actingAsOrgMember($admin, $org)
            ->get('/follow-ups')
            ->assertOk()
            ->assertSee('Run Alert Job Now')
            ->assertSee('Background Follow-up Alert Job Runs');

        $this->actingAsOrgMember($admin, $org)
            ->getJson('/ajax/notifications?category=follow_up')
            ->assertOk()
            ->assertJsonPath('data.0.data.category', 'follow_up');
    }

    public function test_notifications_are_scoped_per_organization_for_members_and_accessible_to_superadmin(): void
    {
        ['organization' => $orgA, 'user' => $adminA] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        ['organization' => $orgB, 'user' => $adminB] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $rep = User::factory()->create();
        $this->addUserToOrg($orgA, $rep, TenantRole::SalesRep->value);
        $this->addUserToOrg($orgB, $rep, TenantRole::SalesRep->value);

        $leadA = Lead::withoutGlobalScope(\App\Modules\Tenancy\Scopes\OrganizationScope::class)->create([
            'organization_id' => $orgA->id,
            'type' => 'B2B',
            'first_name' => 'Alpha',
            'phone' => '+919000000001',
        ]);
        $leadB = Lead::withoutGlobalScope(\App\Modules\Tenancy\Scopes\OrganizationScope::class)->create([
            'organization_id' => $orgB->id,
            'type' => 'B2B',
            'first_name' => 'Beta',
            'phone' => '+919000000002',
        ]);

        $fuA = FollowUp::withoutGlobalScope(\App\Modules\Tenancy\Scopes\OrganizationScope::class)->create([
            'organization_id' => $orgA->id,
            'lead_id' => $leadA->id,
            'assigned_user_id' => $rep->id,
            'type' => 'call',
            'due_at' => now('UTC')->subMinutes(5),
            'status' => 'pending',
        ]);
        $fuB = FollowUp::withoutGlobalScope(\App\Modules\Tenancy\Scopes\OrganizationScope::class)->create([
            'organization_id' => $orgB->id,
            'lead_id' => $leadB->id,
            'assigned_user_id' => $rep->id,
            'type' => 'call',
            'due_at' => now('UTC')->subMinutes(5),
            'status' => 'pending',
        ]);

        ProcessFollowUpAlertsJob::dispatchSync();

        // Rep in Org A only sees Org A's unread notification
        $this->actingAsOrgMember($rep, $orgA)
            ->getJson('/ajax/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // Marking all read in Org A leaves Org B's notification unread
        $this->actingAsOrgMember($rep, $orgA)
            ->postJson('/ajax/notifications/read-all')
            ->assertOk();

        $this->actingAsOrgMember($rep, $orgB)
            ->getJson('/ajax/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // Superadmin without active org still gets 200 on /ajax/notifications
        $superadmin = User::factory()->create(['is_superadmin' => true]);
        $this->actingAs($superadmin)
            ->getJson('/ajax/notifications')
            ->assertOk();
    }
}
