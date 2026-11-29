<?php

namespace Tests\Feature;

use App\Modules\Subscriptions\Models\Coupon;
use App\Modules\Tenancy\Enums\TenantRole;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\WithTenancyHelpers;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;
    use WithTenancyHelpers;

    public function test_guest_sees_relxcrm_brand_trust_pricing_comparison_and_db_coupon_without_leadflow(): void
    {
        $this->seed(SubscriptionPlanSeeder::class);

        $response = $this->get('/');

        $response->assertOk()
            ->assertDontSee('/build/assets/')
            ->assertDontSee('leadflow.in', false)
            ->assertDontSee('LeadFlow CRM', false)
            ->assertSee('RELXCRM')
            ->assertSee('relxcrm.com/dashboard', false)
            ->assertSee('Businzo Technologies (Partnership)')
            ->assertSee('support@relxcrm.com')
            ->assertSee('assets/css/landing.css')
            ->assertSee('assets/js/landing.js')
            ->assertSee(route('register'), false)
            ->assertSee(route('login'), false)
            ->assertSee(route('legal.privacy'), false)
            ->assertSee(route('legal.terms'), false)
            ->assertSee(route('legal.billing'), false)
            ->assertSee(route('legal.verification'), false)
            ->assertSee(route('guide.workflow'), false)
            ->assertSee(route('guide.faq'), false)
            ->assertSee('data-lp-flow-step', false)
            ->assertSee('data-lp-quota-sim', false)
            ->assertSee('data-lp-wa-mode', false)
            ->assertSee('data-lp-stage-board', false)
            ->assertSee('data-lp-reveal', false)
            ->assertSee('Freemium Plan')
            ->assertSee('Free Forever')
            ->assertSee('Starter Plan')
            ->assertSee('2,499/mo')
            ->assertSee('Gold Plan')
            ->assertSee('4,999/mo')
            ->assertSee('Zero-Card Freemium Entry')
            ->assertSee('No GST charged currently (Businzo Technologies is a GST-unregistered partnership firm below the GST registration threshold).')
            ->assertSee('WELCOME20')
            ->assertSee('FESTIVE500')
            ->assertSee('Zoho CRM / Bigin')
            ->assertSee('TeleCRM')
            ->assertSee('Freshsales / HubSpot')
            ->assertSee('Builders &amp; Property', false)
            ->assertSee('Clinics &amp; Health', false)
            ->assertSee('Loans &amp; Finance', false)
            ->assertSee('NexaSoft Solutions')
            ->assertSee('SkillBridge Academy')
            ->assertSee('Mehta Looms')
            ->assertSee('Tally')
            ->assertSee('Razorpay')
            ->assertSee('Org Admin')
            ->assertSee('Email, SMS, WhatsApp');
    }

    public function test_festive500_cycle_1_offer_and_no_gst_disclosure_render_consistently(): void
    {
        $this->seed(SubscriptionPlanSeeder::class);

        Coupon::query()->where('code', 'WELCOME20')->update(['is_active' => false]);
        Coupon::query()->create([
            'code' => 'FESTIVE500',
            'description' => 'Flat ₹500 off Cycle 1 on Starter or Gold for new Org Admin company registrations.',
            'discount_type' => 'fixed',
            'discount_value' => 50000,
            'applicable_plan_codes' => ['starter', 'gold'],
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('FESTIVE500')
            ->assertSee('₹500 off')
            ->assertSee('₹1,999')
            ->assertSee('₹4,499')
            ->assertSee('Businzo Technologies (Partnership)')
            ->assertSee('No GST charged currently');
    }

    public function test_landing_page_rotates_active_db_coupons_via_round_robin_without_hardcoding(): void
    {
        $this->seed(SubscriptionPlanSeeder::class);
        Cache::forget('coupons.round_robin_state');

        Coupon::query()->create([
            'code' => 'FESTIVE30',
            'description' => '30% off festive launch offer.',
            'discount_type' => 'percentage',
            'discount_value' => 30,
            'applicable_plan_codes' => ['starter', 'gold'],
            'is_active' => true,
        ]);

        Coupon::query()->create([
            'code' => 'EXPIRED99',
            'description' => 'Expired offer should never appear.',
            'discount_type' => 'percentage',
            'discount_value' => 99,
            'valid_until' => now()->subDay(),
            'is_active' => true,
        ]);

        $seen = [];
        for ($i = 0; $i < 2; $i++) {
            $html = $this->get('/')->assertOk()->getContent();
            $this->assertStringNotContainsString('EXPIRED99', $html);
            if (str_contains($html, 'WELCOME20')) {
                $seen[] = 'WELCOME20';
            }
            if (str_contains($html, 'FESTIVE30')) {
                $seen[] = 'FESTIVE30';
            }
        }

        sort($seen);
        $this->assertSame(['FESTIVE30', 'WELCOME20'], $seen);
    }

    public function test_legal_pages_render_without_vite_and_show_unregistered_entity_details(): void
    {
        foreach ([route('legal.privacy'), route('legal.terms'), route('legal.billing')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('/build/assets/')
                ->assertDontSee('leadflow.in', false)
                ->assertSee('Businzo Technologies (Partnership)')
                ->assertSee('support@relxcrm.com');
        }

        $this->get(route('legal.billing'))
            ->assertOk()
            ->assertSee('No GST charged currently (Businzo Technologies is a GST-unregistered partnership firm below the GST registration threshold).');
    }

    public function test_authenticated_user_sees_dashboard_cta_on_landing_page(): void
    {
        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $this->actingAsOrgMember($admin, $org);

        $this->get('/')
            ->assertOk()
            ->assertSee(url('/dashboard'), false)
            ->assertSee(route('organizations.index'), false);
    }

    public function test_business_verification_and_guide_pages_render_moved_formal_content_without_vite(): void
    {
        $this->seed(SubscriptionPlanSeeder::class);

        $this->get(route('legal.verification'))
            ->assertOk()
            ->assertDontSee('@vite', false)
            ->assertDontSee('/build/assets/', false)
            ->assertSee('Business, Billing &amp; Security Verification', false)
            ->assertSee('Businzo Technologies (Partnership)')
            ->assertSee('support@relxcrm.com')
            ->assertSee('No GST charged currently')
            ->assertSee('Razorpay')
            ->assertSee('Meta WhatsApp Cloud API')
            ->assertSee('Tally')
            ->assertSee(route('legal.privacy'), false)
            ->assertSee(route('legal.terms'), false)
            ->assertSee(route('legal.billing'), false);

        $this->get(route('guide.workflow'))
            ->assertOk()
            ->assertDontSee('@vite', false)
            ->assertDontSee('/build/assets/', false)
            ->assertSee('How Ad-to-Revenue Attribution Works (Zero False Conversions)')
            ->assertSee('Clear Boundaries: What RELXCRM Handles vs. Keeps Lightweight')
            ->assertSee('Choosing Between RELXCRM, Broader Suites &amp; Telecallers', false)
            ->assertSee('Zoho CRM / Bigin')
            ->assertSee('TeleCRM')
            ->assertSee('Freshsales / HubSpot')
            ->assertSee('Zero-Card Freemium Entry &amp; Industry Templates', false);

        $this->get(route('guide.faq'))
            ->assertOk()
            ->assertDontSee('@vite', false)
            ->assertDontSee('/build/assets/', false)
            ->assertSee('Questions Business Owners Ask Us Most')
            ->assertSee('Does RELXCRM include built-in cloud calling or GST invoicing?')
            ->assertSee('Who can use promotional coupons like FESTIVE500 and B2B referral rewards?')
            ->assertSee('Official Meta WhatsApp Cloud API &amp; Coexistence', false);
    }

    public function test_landing_and_public_nav_menus_render_grouped_dropdown_structure(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-lp-nav-group', false)
            ->assertSee('data-lp-nav-group-btn', false)
            ->assertSee('lp-nav-dropdown', false)
            ->assertSee('Product')
            ->assertSee('Pricing')
            ->assertSee('Resources')
            ->assertSee('#who-it-helps', false)
            ->assertSee('#features', false)
            ->assertSee('#plans', false)
            ->assertSee('#compare', false);

        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee('data-lp-nav-group', false)
            ->assertSee('Resources')
            ->assertSee('Trust &amp; Legal', false)
            ->assertSee('lp-nav-dropdown', false);
    }
}
