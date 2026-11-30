<?php

namespace Tests\Feature\Tenancy;

use App\Models\Organization;
use App\Modules\Campaigns\Models\Campaign;
use App\Modules\Leads\Models\Lead;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Tenancy\Models\UserAccessLog;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Models\TrackingLink;
use Database\Seeders\QaPlanDatasetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaPlanDatasetSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_qa_plan_dataset_seeder_respects_all_plan_restrictions_and_is_idempotent(): void
    {
        $this->seed(QaPlanDatasetSeeder::class);
        // Running twice must remain idempotent and never exceed plan limits
        $this->seed(QaPlanDatasetSeeder::class);

        $slugs = [
            'qa-freemium-studio' => ['users' => 1, 'campaigns' => 1, 'links' => 2, 'leads' => 9],
            'qa-starter-agency' => ['users' => 2, 'campaigns' => 3, 'links' => 4, 'leads' => 22],
            'qa-gold-enterprise' => ['users' => 5, 'campaigns' => 4, 'links' => 6, 'leads' => 48],
        ];

        foreach ($slugs as $slug => $expected) {
            $org = Organization::query()->where('slug', $slug)->firstOrFail();
            $sub = Subscription::query()->where('organization_id', $org->id)->with('plan')->firstOrFail();
            $plan = $sub->plan;

            $userCount = $org->users()->count();
            $campaignCount = Campaign::withoutGlobalScope(OrganizationScope::class)->where('organization_id', $org->id)->count();
            $linkCount = TrackingLink::withoutGlobalScope(OrganizationScope::class)->where('organization_id', $org->id)->count();
            $leadCount = Lead::withoutGlobalScope(OrganizationScope::class)->where('organization_id', $org->id)->count();

            $this->assertSame($expected['users'], $userCount);
            $this->assertSame($expected['campaigns'], $campaignCount);
            $this->assertSame($expected['links'], $linkCount);
            $this->assertSame($expected['leads'], $leadCount);

            if ($plan->user_limit !== null) {
                $this->assertLessThanOrEqual($plan->user_limit, $userCount);
            }
            if ($plan->campaign_limit !== null) {
                $this->assertLessThanOrEqual($plan->campaign_limit, $campaignCount);
            }
            if ($plan->tracking_link_limit !== null) {
                $this->assertLessThanOrEqual($plan->tracking_link_limit, $linkCount);
            }
            if ($plan->lead_limit !== null) {
                $this->assertLessThanOrEqual($plan->lead_limit, $leadCount);
            }
        }

        $this->assertSame(60, UserAccessLog::query()->where('metadata->qa_dataset', true)->count());

        // Superadmin can actually log in via POST /login with QA_PASSWORD and access superadmin routes
        $this->post('/login', [
            'email' => 'superadmin@crm.local',
            'password' => QaPlanDatasetSeeder::QA_PASSWORD,
        ])->assertRedirect('/organizations');

        $this->get('/superadmin/access-heatmap')->assertOk();
    }
}
