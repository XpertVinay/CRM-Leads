<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Organization;
use App\Models\User;
use App\Modules\CustomFields\Models\CustomFieldDefinition;
use App\Modules\Growth\Models\OrganizationReferral;
use App\Modules\Growth\Models\ProductFeedback;
use App\Modules\Leads\Models\Lead;
use App\Modules\Subscriptions\Models\OrganizationQuotaAlert;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tracking\Livewire\TrackingLinkManager;
use App\Modules\Tracking\Models\TrackingLink;
use App\Modules\Tracking\Services\LinkShortenerService;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class FreemiumAndGrowthStrategyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.razorpay.key_id' => 'rzp_test_key123',
            'services.razorpay.key_secret' => 'rzp_test_secret456',
            'services.razorpay.webhook_secret' => 'whsec_test_789',
            'services.razorpay.base_url' => 'https://api.razorpay.com/v1',
        ]);

        $this->seed(SubscriptionPlanSeeder::class);
    }

    public function test_org_admin_can_register_on_freemium_without_payment_and_reach_dashboard_immediately(): void
    {
        $freemium = SubscriptionPlan::query()->where('code', 'freemium')->firstOrFail();

        $response = $this->post('/register', [
            'name' => 'Kiran Patel',
            'email' => 'kiran@freemium.in',
            'organization_name' => 'Patel Consulting',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subscription_plan_id' => $freemium->id,
        ]);

        $response->assertRedirect(route('dashboard'));

        $org = Organization::query()->where('name', 'Patel Consulting')->firstOrFail();
        $this->assertNotEmpty($org->referral_code);

        $sub = Subscription::query()->where('organization_id', $org->id)->firstOrFail();
        $this->assertSame('active', $sub->status);
        $this->assertSame(0, $sub->base_amount_paise);
        $this->assertSame(0, $sub->initial_charge_paise);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Freemium Plan')
            ->assertSee('Quick-Start Activation')
            ->assertSee($org->referral_code);
    }

    public function test_pending_payment_org_can_switch_to_freemium_without_razorpay_checkout(): void
    {
        $starter = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();
        $freemium = SubscriptionPlan::query()->where('code', 'freemium')->firstOrFail();

        $this->post('/register', [
            'name' => 'Meena Joshi',
            'email' => 'meena@pending.in',
            'organization_name' => 'Joshi Traders',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subscription_plan_id' => $starter->id,
        ])->assertRedirect(route('subscription.index', ['checkout' => 1]));

        $this->get('/dashboard')->assertRedirect(route('subscription.index'));

        $res = $this->postJson(route('ajax.subscription.checkout'), [
            'subscription_plan_id' => $freemium->id,
        ]);

        $res->assertOk()
            ->assertJsonPath('free_activated', true)
            ->assertJsonPath('redirect_url', route('dashboard'));

        $this->get('/dashboard')->assertOk();
    }

    public function test_freemium_enforces_lead_quota_triggers_80_and_100_alerts_and_pauses_public_capture(): void
    {
        $freemium = SubscriptionPlan::query()->where('code', 'freemium')->firstOrFail();

        $this->post('/register', [
            'name' => 'Nitin Rao',
            'email' => 'nitin@quotatest.in',
            'organization_name' => 'Rao Realty',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subscription_plan_id' => $freemium->id,
        ])->assertRedirect(route('dashboard'));

        $org = Organization::query()->where('name', 'Rao Realty')->firstOrFail();
        $user = User::query()->whereBlindIndex('email_hash', 'nitin@quotatest.in', 'email')->firstOrFail();

        $link = TrackingLink::query()->create([
            'organization_id' => $org->id,
            'code' => 'rao-link-1',
            'slug' => 'rao-form-1',
            'name' => 'Rao Capture Form',
            'destination_url' => 'https://example.com',
            'channel' => 'ad',
            'is_active' => true,
        ]);

        // Create 8 leads (80% of 10) -> triggers 80% alert once
        for ($i = 1; $i <= 8; $i++) {
            $this->postJson(route('ajax.leads.store'), [
                'type' => 'B2C',
                'first_name' => "Lead{$i}",
                'phone' => '+9198111100' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ])->assertStatus(201);
        }

        $this->assertDatabaseHas('organization_quota_alerts', [
            'organization_id' => $org->id,
            'threshold_percent' => 80,
        ]);
        $this->assertDatabaseMissing('organization_quota_alerts', [
            'organization_id' => $org->id,
            'threshold_percent' => 100,
        ]);

        // Create leads 9 & 10 (100% of 10) -> triggers 100% alert
        for ($i = 9; $i <= 10; $i++) {
            $this->postJson(route('ajax.leads.store'), [
                'type' => 'B2C',
                'first_name' => "Lead{$i}",
                'phone' => '+9198111100' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ])->assertStatus(201);
        }

        $this->assertDatabaseHas('organization_quota_alerts', [
            'organization_id' => $org->id,
            'threshold_percent' => 100,
        ]);
        $this->assertSame(1, OrganizationQuotaAlert::query()->where('organization_id', $org->id)->where('threshold_percent', 80)->count());
        $this->assertSame(1, OrganizationQuotaAlert::query()->where('organization_id', $org->id)->where('threshold_percent', 100)->count());

        // 11th lead is blocked with 402 + upgrade_url
        $this->postJson(route('ajax.leads.store'), [
            'type' => 'B2C',
            'first_name' => 'BlockedLead',
            'phone' => '+919811110099',
        ])->assertStatus(402)
            ->assertJsonPath('quota_reached', true)
            ->assertJsonPath('upgrade_url', route('subscription.index'));

        // Public capture link also auto-pauses (410) at 100% quota
        $this->get(route('tracking-links.capture', ['slug' => $link->slug]))
            ->assertStatus(410);

        $this->assertSame(10, Lead::query()->where('organization_id', $org->id)->count());
        $this->assertGreaterThanOrEqual(2, $user->notifications()->count());
    }

    public function test_freemium_limits_team_seats_campaigns_tracking_links_and_csv_exports(): void
    {
        $freemium = SubscriptionPlan::query()->where('code', 'freemium')->firstOrFail();

        $this->post('/register', [
            'name' => 'Solo Founder',
            'email' => 'solo@freemium.in',
            'organization_name' => 'Solo Works',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subscription_plan_id' => $freemium->id,
        ])->assertRedirect(route('dashboard'));

        // Seat limit = 1 on Freemium
        $this->postJson(route('ajax.organizations.invite'), [
            'email' => 'rep@freemium.in',
            'role' => 'sales_rep',
        ])->assertStatus(402)->assertJsonPath('upgrade_url', route('subscription.index'));

        // Campaign limit = 1 on Freemium
        $this->postJson(route('ajax.campaigns.store'), [
            'name' => 'Campaign One',
            'type' => 'paid_ads',
            'platform' => 'instagram',
        ])->assertStatus(201);

        $this->postJson(route('ajax.campaigns.store'), [
            'name' => 'Campaign Two',
            'type' => 'paid_ads',
            'platform' => 'facebook',
        ])->assertStatus(402);

        // Tracking link limit = 2 on Freemium
        $this->postJson(route('ajax.tracking-links.store'), [
            'name' => 'Link 1',
            'channel' => 'ad',
        ])->assertStatus(201);

        $this->postJson(route('ajax.tracking-links.store'), [
            'name' => 'Link 2',
            'channel' => 'whatsapp',
            'whatsapp_number' => '+919876543210',
        ])->assertStatus(201);

        $this->postJson(route('ajax.tracking-links.store'), [
            'name' => 'Link 3',
            'channel' => 'ad',
        ])->assertStatus(402);

        // CSV exports locked on Freemium
        $this->getJson(route('leads.export'))->assertStatus(402);
        $this->getJson(route('reports.export'))->assertStatus(402);
    }

    public function test_b2b_referral_and_profile_enrichment_award_bonus_leads_and_seed_vertical_fields(): void
    {
        $freemium = SubscriptionPlan::query()->where('code', 'freemium')->firstOrFail();
        $starter = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();

        // 1. Referrer registers on Freemium
        $this->post('/register', [
            'name' => 'Referrer Owner',
            'email' => 'referrer@agency.in',
            'organization_name' => 'Referrer Agency',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subscription_plan_id' => $freemium->id,
        ])->assertRedirect(route('dashboard'));

        $referrerOrg = Organization::query()->where('name', 'Referrer Agency')->firstOrFail();

        // Enrich profile & apply industry template (+3 bonus leads, vertical custom fields seeded)
        $enrichRes = $this->postJson(route('ajax.growth.enrich'), [
            'industry_vertical' => 'realestate',
            'team_size_band' => '2-5',
            'monthly_lead_goal' => 30,
            'primary_channels' => ['WhatsApp', 'Instagram Ads'],
            'apply_industry_template' => true,
        ]);

        $enrichRes->assertOk()
            ->assertJsonPath('bonus_awarded', 3);

        $this->assertSame(3, $referrerOrg->fresh()->bonus_lead_credits);
        $this->assertSame('realestate', $referrerOrg->fresh()->industry_vertical);
        $this->assertGreaterThanOrEqual(4, CustomFieldDefinition::query()->where('organization_id', $referrerOrg->id)->count());

        // Submit product enrichment feedback
        $this->postJson(route('ajax.growth.feedback'), [
            'category' => 'integration',
            'requested_channel' => 'IndiaMART API',
            'rating' => 5,
            'message' => 'Please add automatic IndiaMART enquiry sync.',
        ])->assertStatus(201);

        $this->assertDatabaseHas('product_feedback', [
            'organization_id' => $referrerOrg->id,
            'requested_channel' => 'IndiaMART API',
        ]);

        // 2. Referred organization registers with referral code on Starter and completes Razorpay payment
        $this->post('/logout');

        $this->post('/register', [
            'name' => 'Referred Buyer',
            'email' => 'buyer@referred.in',
            'organization_name' => 'Referred Builders',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subscription_plan_id' => $starter->id,
            'referral_code' => $referrerOrg->referral_code,
        ])->assertRedirect(route('subscription.index', ['checkout' => 1]));

        $referredOrg = Organization::query()->where('name', 'Referred Builders')->firstOrFail();
        $this->assertSame($referrerOrg->id, $referredOrg->referred_by_organization_id);
        // Signup bonus: +5 for referrer (3 + 5 = 8) and +5 for referred
        $this->assertSame(8, $referrerOrg->fresh()->bonus_lead_credits);
        $this->assertSame(5, $referredOrg->fresh()->bonus_lead_credits);

        $this->assertDatabaseHas('organization_referrals', [
            'referrer_organization_id' => $referrerOrg->id,
            'referred_organization_id' => $referredOrg->id,
            'status' => OrganizationReferral::STATUS_REGISTERED,
        ]);

        // Activate referred org's paid Starter subscription via Razorpay callback
        Http::fake([
            'https://api.razorpay.com/v1/plans' => Http::response(['id' => 'plan_rzp_starter'], 200),
            'https://api.razorpay.com/v1/subscriptions' => Http::response(['id' => 'sub_rzp_ref_001', 'status' => 'created'], 200),
        ]);

        $this->postJson(route('ajax.subscription.checkout'), [
            'subscription_plan_id' => $starter->id,
        ])->assertOk();

        $sub = Subscription::query()->where('organization_id', $referredOrg->id)->latest('id')->firstOrFail();
        $paymentId = 'pay_rzp_ref_001';
        $sig = hash_hmac('sha256', "{$paymentId}|sub_rzp_ref_001", 'rzp_test_secret456');

        $this->postJson(route('ajax.subscription.verify'), [
            'local_subscription_id' => $sub->id,
            'razorpay_payment_id' => $paymentId,
            'razorpay_subscription_id' => 'sub_rzp_ref_001',
            'razorpay_signature' => $sig,
        ])->assertOk();

        // Referrer gets +10 paid referral bonus leads (8 + 10 = 18) & ₹500 credit recorded
        $this->assertSame(18, $referrerOrg->fresh()->bonus_lead_credits);
        $this->assertDatabaseHas('organization_referrals', [
            'referrer_organization_id' => $referrerOrg->id,
            'referred_organization_id' => $referredOrg->id,
            'status' => OrganizationReferral::STATUS_REWARDED,
            'credit_paise_awarded' => 50000,
        ]);
    }

    public function test_org_admin_can_register_without_passing_subscription_plan_id_and_defaults_to_freemium(): void
    {
        $freemium = SubscriptionPlan::query()->where('code', 'freemium')->firstOrFail();

        $this->get('/register')
            ->assertOk()
            ->assertSee('id="reg-register-free-btn"', false)
            ->assertSee('data-plan-free="1"', false);

        $response = $this->post('/register', [
            'name' => 'Asha Nair',
            'email' => 'asha@noplan.in',
            'organization_name' => 'Nair Ventures',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $org = Organization::query()->where('name', 'Nair Ventures')->firstOrFail();
        $sub = Subscription::query()->where('organization_id', $org->id)->firstOrFail();

        $this->assertSame($freemium->id, $sub->subscription_plan_id);
        $this->assertSame('active', $sub->status);
        $this->assertSame(0, $sub->initial_charge_paise);

        $this->get('/dashboard')->assertOk();
    }

    public function test_org_admin_can_register_without_paid_plan_even_when_only_paid_plans_are_active(): void
    {
        SubscriptionPlan::query()->where('code', 'freemium')->delete();
        SubscriptionPlan::flushCache();

        $this->get('/register')
            ->assertOk()
            ->assertSee('id="reg-register-free-btn"', false)
            ->assertSee('data-plan-free="1"', false)
            ->assertSee('Freemium / Free Workspace');

        $response = $this->post('/register', [
            'name' => 'Vikram Singh',
            'email' => 'vikram@paidonly.in',
            'organization_name' => 'Singh Logistics',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subscription_plan_id' => '',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $org = Organization::query()->where('name', 'Singh Logistics')->firstOrFail();
        $this->assertDatabaseMissing('subscriptions', ['organization_id' => $org->id]);
        $this->get('/dashboard')->assertOk();
    }

    public function test_active_paid_org_must_cancel_before_switching_to_freemium_and_can_switch_after_cycle_end_cancel(): void
    {
        $starter = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();
        $freemium = SubscriptionPlan::query()->where('code', 'freemium')->firstOrFail();

        $this->post('/register', [
            'name' => 'Rohan Mehta',
            'email' => 'rohan@paidswitch.in',
            'organization_name' => 'Mehta Enterprises',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subscription_plan_id' => $starter->id,
        ])->assertRedirect(route('subscription.index', ['checkout' => 1]));

        $org = Organization::query()->where('name', 'Mehta Enterprises')->firstOrFail();
        $paidSub = Subscription::query()->where('organization_id', $org->id)->latest('id')->firstOrFail();
        $paidSub->update([
            'status' => 'active',
            'razorpay_subscription_id' => 'sub_rzp_paid_001',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        // Uncancelled active paid subscription cannot switch to Freemium directly.
        $this->postJson(route('ajax.subscription.checkout'), [
            'subscription_plan_id' => $freemium->id,
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Cancel your active paid subscription before switching to the Freemium plan.');

        // Cancel via Razorpay at cycle end.
        Http::fake([
            'https://api.razorpay.com/v1/subscriptions/sub_rzp_paid_001/cancel' => Http::response([
                'id' => 'sub_rzp_paid_001',
                'status' => 'active',
                'cancel_at_cycle_end' => true,
            ], 200),
        ]);

        $this->postJson(route('ajax.subscription.cancel'), [
            'cancel_at_cycle_end' => true,
        ])->assertOk()
            ->assertJsonPath('cancel_at_period_end', true);

        $paidSub->refresh();
        $this->assertSame('active', $paidSub->status);
        $this->assertTrue($paidSub->cancel_at_period_end);
        $this->assertNotNull($paidSub->cancelled_at);
        $originalCancelledAt = $paidSub->cancelled_at->toDateTimeString();

        $this->get(route('subscription.index'))
            ->assertOk()
            ->assertSee('CANCELLING AT PERIOD END')
            ->assertSee('Cancellation scheduled');

        // Now switching to Freemium succeeds without calling Razorpay again and supersedes the cancelled paid subscription.
        $this->postJson(route('ajax.subscription.checkout'), [
            'subscription_plan_id' => $freemium->id,
        ])->assertOk()
            ->assertJsonPath('free_activated', true)
            ->assertJsonPath('redirect_url', route('dashboard'));

        $paidSub->refresh();
        $this->assertSame('cancelled', $paidSub->status);
        $this->assertSame($originalCancelledAt, $paidSub->cancelled_at?->toDateTimeString());

        $newSub = Subscription::query()->where('organization_id', $org->id)->latest('id')->firstOrFail();
        $this->assertSame($freemium->id, $newSub->subscription_plan_id);
        $this->assertSame('active', $newSub->status);
        $this->assertSame(0, $newSub->base_amount_paise);

        $this->get('/dashboard')->assertOk();
    }

    public function test_livewire_and_shortener_service_enforce_database_tracking_link_limits(): void
    {
        $freemium = SubscriptionPlan::query()->where('code', 'freemium')->firstOrFail();

        $this->post('/register', [
            'name' => 'Link Quota Owner',
            'email' => 'links@freemium.in',
            'organization_name' => 'Link Quota Org',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subscription_plan_id' => $freemium->id,
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->get()->first(fn (User $candidate): bool => $candidate->email === 'links@freemium.in');
        $this->assertNotNull($user);
        $org = Organization::query()->where('name', 'Link Quota Org')->firstOrFail();

        app(TenantContext::class)->setTenant($org);
        $this->withSession(['active_organization_id' => $org->id]);

        // Create 2 links through the Livewire TrackingLinkManager UI (Freemium DB limit = 2)
        Livewire::actingAs($user)
            ->test(TrackingLinkManager::class)
            ->call('openCreateModal')
            ->assertSet('showCreateModal', true)
            ->set('name', 'LW Link 1')
            ->set('channel', 'ad')
            ->call('createLink')
            ->assertHasNoErrors()
            ->assertSet('showCreateModal', false)
            ->call('openCreateModal')
            ->assertSet('showCreateModal', true)
            ->set('name', 'LW Link 2')
            ->set('channel', 'whatsapp')
            ->call('createLink')
            ->assertHasNoErrors()
            ->assertSet('showCreateModal', false);

        $this->assertSame(2, TrackingLink::withoutGlobalScope(\App\Modules\Tenancy\Scopes\OrganizationScope::class)
            ->where('organization_id', $org->id)
            ->count());

        // Modal cannot be opened once limit is reached, and direct createLink() submission is blocked
        Livewire::actingAs($user)
            ->test(TrackingLinkManager::class)
            ->assertSee('2/2')
            ->call('openCreateModal')
            ->assertSet('showCreateModal', false)
            ->assertSet('quotaErrorMessage', fn (?string $msg): bool => is_string($msg) && str_contains($msg, '2/2'))
            ->set('name', 'LW Link 3 Blocked')
            ->set('channel', 'ad')
            ->call('createLink')
            ->assertHasErrors(['tracking_link_limit'])
            ->assertSet('showCreateModal', false);

        $this->assertSame(2, TrackingLink::withoutGlobalScope(\App\Modules\Tenancy\Scopes\OrganizationScope::class)
            ->where('organization_id', $org->id)
            ->count());

        // Direct LinkShortenerService::create() also enforces DB limit
        try {
            app(LinkShortenerService::class)->create($org, [
                'name' => 'Service Link 3 Blocked',
                'channel' => 'ad',
            ]);
            $this->fail('Expected ValidationException when tracking link limit is reached.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tracking_link_limit', $e->errors());
        }

        $this->assertSame(2, TrackingLink::withoutGlobalScope(\App\Modules\Tenancy\Scopes\OrganizationScope::class)
            ->where('organization_id', $org->id)
            ->count());

        // Deleting one link frees a slot
        $firstLink = TrackingLink::withoutGlobalScope(\App\Modules\Tenancy\Scopes\OrganizationScope::class)
            ->where('organization_id', $org->id)
            ->orderBy('id')
            ->firstOrFail();

        Livewire::actingAs($user)
            ->test(TrackingLinkManager::class)
            ->call('deleteLink', $firstLink->id)
            ->assertSet('quotaErrorMessage', null)
            ->call('openCreateModal')
            ->assertSet('showCreateModal', true)
            ->set('name', 'LW Link Replacement')
            ->set('channel', 'ad')
            ->call('createLink')
            ->assertHasNoErrors();

        $this->assertSame(2, TrackingLink::withoutGlobalScope(\App\Modules\Tenancy\Scopes\OrganizationScope::class)
            ->where('organization_id', $org->id)
            ->count());

        // Updating tracking_link_limit in DB dynamically updates allowed count
        $freemium->update(['tracking_link_limit' => 3]);

        Livewire::actingAs($user)
            ->test(TrackingLinkManager::class)
            ->call('openCreateModal')
            ->assertSet('showCreateModal', true)
            ->set('name', 'LW Link 3 Allowed After DB Update')
            ->set('channel', 'ad')
            ->call('createLink')
            ->assertHasNoErrors()
            ->call('openCreateModal')
            ->assertSet('showCreateModal', false)
            ->set('name', 'LW Link 4 Blocked')
            ->set('channel', 'ad')
            ->call('createLink')
            ->assertHasErrors(['tracking_link_limit']);

        $this->assertSame(3, TrackingLink::withoutGlobalScope(\App\Modules\Tenancy\Scopes\OrganizationScope::class)
            ->where('organization_id', $org->id)
            ->count());
    }
}
