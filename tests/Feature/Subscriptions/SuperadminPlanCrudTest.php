<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperadminPlanCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_superadmin_cannot_see_menu_or_access_superadmin_plan_crud(): void
    {
        $user = User::factory()->create(['is_superadmin' => false]);
        $org = Organization::create([
            'name' => 'Tenant Org',
            'slug' => 'tenant-org-' . uniqid(),
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
            'status' => 'active',
        ]);
        $org->users()->attach($user->id, ['role' => 'org_admin']);

        $plan = SubscriptionPlan::create([
            'code' => 'starter_test',
            'name' => 'Starter Test',
            'price_paise' => 99900,
            'currency' => 'INR',
            'billing_interval' => 'month',
            'lead_limit' => 25,
            'user_limit' => 2,
            'extra_user_price_paise' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($user)
            ->withSession(['active_organization_id' => $org->id, 'locale_selected' => true])
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('href="' . route('superadmin.plans.index') . '"', false);

        $this->actingAs($user)->get('/superadmin/plans')->assertForbidden();
        $this->actingAs($user)->post('/superadmin/plans', [])->assertForbidden();
        $this->actingAs($user)->patch("/superadmin/plans/{$plan->id}", [])->assertForbidden();
        $this->actingAs($user)->delete("/superadmin/plans/{$plan->id}")->assertForbidden();
    }

    public function test_superadmin_sees_menu_and_can_crud_subscription_plans(): void
    {
        $superadmin = User::factory()->create(['is_superadmin' => true]);

        $this->actingAs($superadmin)
            ->withSession(['locale_selected' => true])
            ->get('/superadmin/plans')
            ->assertOk()
            ->assertSee('href="' . route('superadmin.plans.index') . '"', false)
            ->assertSee('Subscription Plans (Superadmin CRUD)');

        $createResponse = $this->actingAs($superadmin)->post('/superadmin/plans', [
            'code' => 'Scale Pro',
            'name' => 'Scale Pro',
            'description' => 'For scaling teams',
            'price_paise' => 499900,
            'currency' => 'inr',
            'billing_interval' => 'month',
            'lead_limit' => 250,
            'user_limit' => 10,
            'campaign_limit' => 20,
            'tracking_link_limit' => 50,
            'extra_user_price_paise' => 29900,
            'badge_text' => 'Best Value',
            'razorpay_plan_id' => 'plan_rzp_123',
            'features_text' => "250 leads/mo\n10 seats\nPriority support",
            'sort_order' => 30,
            'allow_csv_export' => '1',
            'is_active' => '1',
        ]);

        $createResponse->assertRedirect(route('superadmin.plans.index'));

        $plan = SubscriptionPlan::query()->where('code', 'scale_pro')->firstOrFail();
        $this->assertSame('Scale Pro', $plan->name);
        $this->assertSame('INR', $plan->currency);
        $this->assertSame(['250 leads/mo', '10 seats', 'Priority support'], $plan->features);
        $this->assertTrue($plan->allow_csv_export);
        $this->assertFalse($plan->is_free);
        $this->assertTrue($plan->is_active);

        $updateResponse = $this->actingAs($superadmin)->patch("/superadmin/plans/{$plan->id}", [
            'code' => 'scale_pro',
            'name' => 'Scale Pro Plus',
            'description' => 'Updated summary',
            'price_paise' => 599900,
            'currency' => 'INR',
            'billing_interval' => 'month',
            'lead_limit' => 300,
            'user_limit' => 15,
            'campaign_limit' => '',
            'tracking_link_limit' => '',
            'extra_user_price_paise' => 39900,
            'badge_text' => 'Popular',
            'razorpay_plan_id' => 'plan_rzp_123',
            'features_text' => "300 leads/mo\nUnlimited campaigns",
            'sort_order' => 40,
            'is_active' => '1',
        ]);

        $updateResponse->assertRedirect(route('superadmin.plans.index'));
        $plan->refresh();

        $this->assertSame('Scale Pro Plus', $plan->name);
        $this->assertSame(599900, $plan->price_paise);
        $this->assertNull($plan->campaign_limit);
        $this->assertNull($plan->razorpay_plan_id);
        $this->assertFalse($plan->allow_csv_export);

        $deleteResponse = $this->actingAs($superadmin)->delete("/superadmin/plans/{$plan->id}");
        $deleteResponse->assertRedirect(route('superadmin.plans.index'));
        $this->assertDatabaseMissing('subscription_plans', ['id' => $plan->id]);
    }

    public function test_superadmin_cannot_delete_plan_with_existing_subscriptions(): void
    {
        $superadmin = User::factory()->create(['is_superadmin' => true]);
        $org = Organization::create([
            'name' => 'Subscribed Org',
            'slug' => 'subscribed-org-' . uniqid(),
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create([
            'code' => 'in_use_plan',
            'name' => 'In Use Plan',
            'price_paise' => 199900,
            'currency' => 'INR',
            'billing_interval' => 'month',
            'lead_limit' => 50,
            'user_limit' => 5,
            'extra_user_price_paise' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Subscription::create([
            'organization_id' => $org->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'base_amount_paise' => 199900,
            'initial_charge_paise' => 199900,
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        $this->actingAs($superadmin)
            ->delete("/superadmin/plans/{$plan->id}")
            ->assertRedirect(route('superadmin.plans.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('subscription_plans', ['id' => $plan->id]);
    }
}
