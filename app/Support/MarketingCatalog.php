<?php

namespace App\Support;

use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Subscriptions\Services\BillingTaxService;
use App\Modules\Subscriptions\Services\CouponService;
use Illuminate\Support\Collection;

class MarketingCatalog
{
    public function __construct(
        private readonly BillingTaxService $billingTaxService,
        private readonly CouponService $couponService,
    ) {
    }

    /**
     * Assemble centralized, single-source-of-truth data for the landing page and public views.
     *
     * @return array<string, mixed>
     */
    public function forLandingPage(): array
    {
        $billingSettings = $this->billingTaxService->settings();
        $plans = $this->resolvedPlans();
        $freemium = $plans->firstWhere('code', 'freemium');
        $starter = $plans->firstWhere('code', 'starter') ?? $plans->first();
        $gold = $plans->firstWhere('code', 'gold') ?? $plans->last();

        $dbPlans = SubscriptionPlan::activeCached();
        $featuredCoupon = $this->couponService->formatPromotionalCoupon(
            $this->couponService->nextRoundRobinPromotionalCoupon(),
            $dbPlans->isNotEmpty() ? $dbPlans : $this->hydratePlanModels($plans),
        );

        $industries = config('relxcrm.industries', []);
        $defaultIndustryKey = array_key_first($industries) ?: 'saas';
        $defaultIndustry = $industries[$defaultIndustryKey] ?? [];

        return [
            'brand' => [
                'name' => $this->brandName($billingSettings->brand_name ?? null),
                'domain' => $billingSettings->domain ?: (string) config('relxcrm.brand.domain', 'relxcrm.com'),
                'dashboard_url' => ($billingSettings->domain ?: 'relxcrm.com') . '/dashboard',
                'legal_entity' => $billingSettings->legal_entity_name ?: (string) config('relxcrm.brand.legal_entity', 'Businzo Technologies (Partnership)'),
            ],
            'support' => [
                'email' => $billingSettings->support_email ?: (string) config('relxcrm.support.email', 'support@relxcrm.com'),
                'hours' => $billingSettings->support_hours ?: (string) config('relxcrm.support.hours', 'Mon–Sat, 10:00 AM – 7:00 PM IST'),
            ],
            'tax' => [
                'gst_enabled' => (bool) $billingSettings->gst_enabled && $billingSettings->effectiveTaxRate() > 0,
                'gst_number' => $billingSettings->gst_number ?: null,
                'tax_label' => $billingSettings->tax_label ?: 'GST',
                'tax_rate_percent' => $billingSettings->effectiveTaxRate(),
                'summary_note' => $this->billingTaxService->summaryNote($billingSettings),
                'short_badge' => ($billingSettings->gst_enabled && $billingSettings->effectiveTaxRate() > 0)
                    ? __('+ :rate% :label', [
                        'rate' => rtrim(rtrim(number_format($billingSettings->effectiveTaxRate(), 2), '0'), '.'),
                        'label' => $billingSettings->tax_label ?: 'GST',
                    ])
                    : __('Flat pricing · ₹0 GST extra'),
            ],
            'plans' => $plans->values()->all(),
            'freemium' => $freemium,
            'starter' => $starter,
            'gold' => $gold,
            'featured_coupon' => $featuredCoupon,
            'industries' => $industries,
            'default_industry_key' => $defaultIndustryKey,
            'default_industry' => $defaultIndustry,
            'growth_strategy' => config('relxcrm.growth_strategy', []),
            'workflow_modes' => config('relxcrm.workflow_modes', []),
            'competitors' => config('relxcrm.competitors', []),
            'testimonials' => config('relxcrm.testimonials', []),
            'faqs' => $faqs = $this->buildFaqs($freemium, $starter, $gold, $billingSettings, $featuredCoupon),
            'json_ld' => $this->buildLandingJsonLd(
                $this->brandName($billingSettings->brand_name ?? null),
                $billingSettings->domain ?: (string) config('relxcrm.brand.domain', 'relxcrm.com'),
                $billingSettings->legal_entity_name ?: (string) config('relxcrm.brand.legal_entity', 'Businzo Technologies (Partnership)'),
                $billingSettings->support_email ?: (string) config('relxcrm.support.email', 'support@relxcrm.com'),
                $plans->values()->all(),
                $faqs,
            ),
        ];
    }

    /**
     * Resolve plan definitions from DB when available, falling back to config defaults.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function resolvedPlans(): Collection
    {
        $fallbacks = config('relxcrm.plans_fallback', []);
        $dbPlans = SubscriptionPlan::activeCached();

        if ($dbPlans->isEmpty()) {
            return collect($fallbacks)->values()->map(function (array $plan): array {
                $priceRupees = (int) round(((int) $plan['price_paise']) / 100);
                $extraSeatRupees = (int) round(((int) $plan['extra_user_price_paise']) / 100);

                return array_merge($plan, [
                    'price_formatted' => '₹' . number_format($priceRupees),
                    'extra_user_formatted' => '₹' . number_format($extraSeatRupees),
                ]);
            });
        }

        return $dbPlans->map(function (SubscriptionPlan $plan) use ($fallbacks): array {
            $fb = $fallbacks[$plan->code] ?? [];
            $features = is_array($plan->features) && $plan->features !== []
                ? $plan->features
                : ($fb['features'] ?? []);

            return [
                'id' => $plan->id,
                'code' => $plan->code,
                'name' => $plan->name,
                'description' => $plan->description ?: ($fb['description'] ?? ''),
                'price_paise' => (int) $plan->price_paise,
                'price_formatted' => $plan->formattedPrice(),
                'currency' => $plan->currency ?: 'INR',
                'billing_interval' => $plan->billing_interval ?: 'month',
                'lead_limit' => (int) $plan->lead_limit,
                'user_limit' => (int) $plan->user_limit,
                'campaign_limit' => $plan->campaign_limit !== null ? (int) $plan->campaign_limit : ($fb['campaign_limit'] ?? null),
                'tracking_link_limit' => $plan->tracking_link_limit !== null ? (int) $plan->tracking_link_limit : ($fb['tracking_link_limit'] ?? null),
                'allow_csv_export' => (bool) $plan->allow_csv_export,
                'is_free' => $plan->isFree(),
                'extra_user_price_paise' => (int) $plan->extra_user_price_paise,
                'extra_user_formatted' => $plan->formattedExtraUserPrice(),
                'featured' => (bool) ($fb['featured'] ?? ($plan->code === 'gold')),
                'ribbon' => $plan->badge_text ?: ($fb['ribbon'] ?? ($plan->code === 'gold' ? 'Best Value' : ($plan->isFree() ? 'Free Forever' : null))),
                'features' => $features,
            ];
        })->values();
    }

    /**
     * @return array<string, string>
     */
    public function legalContext(): array
    {
        $settings = $this->billingTaxService->settings();

        return [
            'brand_name' => $this->brandName($settings->brand_name ?? null),
            'domain' => $settings->domain ?: (string) config('relxcrm.brand.domain', 'relxcrm.com'),
            'legal_entity' => $settings->legal_entity_name ?: (string) config('relxcrm.brand.legal_entity', 'Businzo Technologies (Partnership)'),
            'support_email' => $settings->support_email ?: (string) config('relxcrm.support.email', 'support@relxcrm.com'),
            'support_hours' => $settings->support_hours ?: (string) config('relxcrm.support.hours', 'Mon–Sat, 10:00 AM – 7:00 PM IST'),
            'tax_summary' => $this->billingTaxService->summaryNote($settings),
            'gst_enabled' => (bool) $settings->gst_enabled && $settings->effectiveTaxRate() > 0 ? '1' : '0',
            'gst_number' => (string) ($settings->gst_number ?? ''),
        ];
    }

    private function brandName(?string $settingsName): string
    {
        $configured = config('app.name');
        if ($configured && $configured !== 'Laravel') {
            return (string) $configured;
        }

        return $settingsName ?: (string) config('relxcrm.brand.name', 'RELXCRM');
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $plans
     * @return Collection<int, SubscriptionPlan>
     */
    private function hydratePlanModels(Collection $plans): Collection
    {
        return $plans->map(static function (array $plan): SubscriptionPlan {
            $model = new SubscriptionPlan();
            $model->forceFill([
                'code' => $plan['code'],
                'name' => $plan['name'],
                'price_paise' => $plan['price_paise'],
                'currency' => $plan['currency'] ?? 'INR',
                'billing_interval' => $plan['billing_interval'] ?? 'month',
                'lead_limit' => $plan['lead_limit'],
                'user_limit' => $plan['user_limit'],
                'extra_user_price_paise' => $plan['extra_user_price_paise'],
            ]);

            return $model;
        });
    }

    /**
     * @param  array<string, mixed>|null  $freemium
     * @param  array<string, mixed>|null  $starter
     * @param  array<string, mixed>|null  $gold
     * @param  array<string, mixed>|null  $featuredCoupon
     * @return array<int, array{q: string, a: string}>
     */
    private function buildFaqs(
        ?array $freemium,
        ?array $starter,
        ?array $gold,
        mixed $billingSettings,
        ?array $featuredCoupon,
    ): array {
        $freemiumLeads = $freemium['lead_limit'] ?? 10;
        $freemiumSeats = $freemium['user_limit'] ?? 1;
        $starterPrice = $starter['price_formatted'] ?? '₹2,499';
        $goldPrice = $gold['price_formatted'] ?? '₹4,999';
        $starterLeads = $starter['lead_limit'] ?? 25;
        $goldLeads = $gold['lead_limit'] ?? 75;
        $starterSeats = $starter['user_limit'] ?? 2;
        $goldSeats = $gold['user_limit'] ?? 5;
        $starterExtraSeat = $starter['extra_user_formatted'] ?? '₹900';
        $goldExtraSeat = $gold['extra_user_formatted'] ?? '₹700';

        $taxAnswer = ($billingSettings->gst_enabled && $billingSettings->effectiveTaxRate() > 0)
            ? __('Subscriptions run securely via Razorpay using UPI Autopay, Debit/Credit Cards, or NetBanking, and you can cancel anytime from your billing page. :tax_note You can also save your company GSTIN during sign-up or in Organization Settings.', [
                'tax_note' => $this->billingTaxService->summaryNote($billingSettings),
            ])
            : __('Subscriptions run securely via Razorpay using UPI Autopay, Debit/Credit Cards, or NetBanking, and you can cancel anytime from your billing page. Currently, no GST is charged on plans or top-ups as Businzo Technologies (Partnership) is a GST-unregistered partnership firm below the GST registration threshold. If GST becomes applicable later, any tax rate and GSTIN updates are managed centrally from our billing panel and shown transparently before checkout.');

        $couponAnswer = $featuredCoupon !== null
            ? __('Promotional coupons (such as active code :code for :discount on Cycle 1:festive_clause) and B2B referral credits are strictly for Organization Admins (Business Owners) registering or referring a company—invited staff seats are not eligible. Enter your uppercase promo code during Step 2 of company sign-up or on the Billing page; 100% discount coupons authorize a ₹1 Razorpay mandate for Cycle 1 before standard Cycle 2 renewal. For B2B referrals, once the referred organization completes its first paid billing cycle, your referral credit applies automatically toward your upcoming renewal.', [
                'code' => $featuredCoupon['code'],
                'discount' => $featuredCoupon['discount_label'],
                'festive_clause' => $featuredCoupon['code'] === 'FESTIVE500' ? '' : __(', or FESTIVE500 for ₹500 off Cycle 1 when active'),
            ])
            : __('Promotional coupons (such as FESTIVE500 for ₹500 off Cycle 1 when active) and B2B referral credits are strictly for Organization Admins (Business Owners) registering or referring a company—invited staff seats are not eligible. Active promo codes can be applied during Step 2 of company sign-up or on your Billing page, and B2B referral credits apply toward your next renewal once the referred business completes its first paid billing cycle.');

        return [
            [
                'q' => __('What is included in the ₹0 Freemium Plan, and is a payment card required?'),
                'a' => __('No payment card or Razorpay mandate is required to start on Freemium. You get :freemium_leads qualified leads/month, :freemium_seats Org Admin seat, 1 active campaign, 2 tracking links, full B2B & B2C pipeline stages, follow-ups, and Day-1 WhatsApp handoff. You can also unlock bonus lead credits by enriching your business profile (+3 leads) and referring partner organizations (+5 leads on signup, +10 leads & ₹500 credit when they go paid), or upgrade to Starter (:starter_price/mo) or Gold (:gold_price/mo) anytime.', [
                    'freemium_leads' => $freemiumLeads,
                    'freemium_seats' => $freemiumSeats,
                    'starter_price' => $starterPrice,
                    'gold_price' => $goldPrice,
                ]),
            ],
            [
                'q' => __('Why are monthly caps set at 10 leads (Freemium), 25 leads (Starter), and 75 leads (Gold)?'),
                'a' => __('RELXCRM only counts intent-screened, qualified enquiries submitted via /go/slug—raw ad clicks on /l/code links never count toward your cap. For B2B services, builders, clinics, loan advisors, and wholesale teams, :freemium_leads–:gold_leads serious buyer enquiries per month from Instagram, Google, Justdial, and IndiaMART represents a focused pipeline where one closed deal covers months of CRM cost. Start free on Freemium (:freemium_leads leads/mo), then upgrade to Starter (:starter_leads leads/mo) or Gold (:gold_leads leads/mo at :gold_price/mo) as volume grows.', [
                    'freemium_leads' => $freemiumLeads,
                    'starter_leads' => $starterLeads,
                    'gold_leads' => $goldLeads,
                    'gold_price' => $goldPrice,
                ]),
            ],
            [
                'q' => __('What happens when my monthly lead limit is reached?'),
                'a' => __('Metered lead capture pauses automatically at 100% so you never get an unapproved overage bill. The Business Owner (Org Admin) receives alerts at 80% and again at 100% via Email, SMS, WhatsApp, and Push Notification—with one-tap access to approve pay-per-lead top-ups or upgrade to Gold (:gold_price/mo) during weekend or festive spikes.', [
                    'gold_price' => $goldPrice,
                ]),
            ],
            [
                'q' => __('How do team seats and extra user charges work?'),
                'a' => __('Starter (:starter_price/mo) includes :starter_seats users and Gold (:gold_price/mo) includes :gold_seats users. When your team grows, you can add extra staff anytime starting at :starter_extra/user/mo on Starter and :gold_extra/user/mo on Gold (rates vary by industry).', [
                    'starter_price' => $starterPrice,
                    'gold_price' => $goldPrice,
                    'starter_seats' => $starterSeats,
                    'gold_seats' => $goldSeats,
                    'starter_extra' => $starterExtraSeat,
                    'gold_extra' => $goldExtraSeat,
                ]),
            ],
            [
                'q' => __('How do Razorpay payments, UPI Autopay, and GST billing work?'),
                'a' => $taxAnswer,
            ],
            [
                'q' => __('Who can use promotional coupons like FESTIVE500 and B2B referral rewards?'),
                'a' => $couponAnswer,
            ],
            [
                'q' => __('Do I need an official WhatsApp API before I start, and are Meta fees included?'),
                'a' => __('No. You can start on Day 1 with your existing business WhatsApp number (₹0 extra API fee) for instant lead alerts and one-tap replies, alongside Call and Email logging. Whenever you are ready, you can connect official Meta WhatsApp Cloud API (WABA) templates and Coexistence mode. RELXCRM plan and top-up fees cover CRM software usage only—any official Meta WhatsApp Business API conversation charges (outside Meta’s free 24-hour customer reply window) are billed separately by Meta.'),
            ],
            [
                'q' => __('Does RELXCRM include built-in cloud calling or GST invoicing?'),
                'a' => __('RELXCRM keeps your team fast by focusing on enquiry capture, ad ROI, follow-up reminders, pipeline stages through payment closure, click-to-call with manual call logging, and one-click CSV/Excel exports. Heavy SIM/cloud auto-dialers (like TeleCRM) and statutory GST tax invoicing or accounting (such as Tally or Zoho Books) are intentionally out of scope.'),
            ],
        ];
    }

    /**
     * Build Schema.org JSON-LD graph for search engines and AI answer engines (SEO / GEO).
     *
     * @param  array<int, array<string, mixed>>  $plans
     * @param  array<int, array{q: string, a: string}>  $faqs
     * @return array<string, mixed>
     */
    private function buildLandingJsonLd(
        string $brandName,
        string $domain,
        string $legalEntity,
        string $supportEmail,
        array $plans,
        array $faqs,
    ): array {
        $baseUrl = 'https://' . ltrim(preg_replace('#^https?://#i', '', $domain) ?: 'relxcrm.com', '/');
        $offers = [];

        foreach ($plans as $plan) {
            $priceInr = number_format(((int) ($plan['price_paise'] ?? 0)) / 100, 2, '.', '');
            $offers[] = [
                '@type' => 'Offer',
                'name' => (string) ($plan['name'] ?? 'Plan'),
                'description' => (string) ($plan['description'] ?? ''),
                'price' => $priceInr,
                'priceCurrency' => (string) ($plan['currency'] ?? 'INR'),
                'availability' => 'https://schema.org/InStock',
                'url' => $baseUrl . '/register?plan=' . urlencode((string) ($plan['code'] ?? 'freemium')),
            ];
        }

        $faqEntities = [];
        foreach ($faqs as $faq) {
            $faqEntities[] = [
                '@type' => 'Question',
                'name' => $faq['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['a'],
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => $baseUrl . '/#organization',
                    'name' => $brandName,
                    'legalName' => $legalEntity,
                    'url' => $baseUrl,
                    'logo' => $baseUrl . '/icons/icon-512x512.png',
                    'email' => $supportEmail,
                    'contactPoint' => [
                        [
                            '@type' => 'ContactPoint',
                            'email' => $supportEmail,
                            'contactType' => 'customer support',
                            'areaServed' => 'IN',
                            'availableLanguage' => ['English', 'Hindi'],
                        ],
                    ],
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => $baseUrl . '/#website',
                    'url' => $baseUrl,
                    'name' => $brandName,
                    'publisher' => ['@id' => $baseUrl . '/#organization'],
                    'inLanguage' => ['en-IN', 'hi-IN'],
                ],
                [
                    '@type' => 'SoftwareApplication',
                    '@id' => $baseUrl . '/#software',
                    'name' => $brandName,
                    'applicationCategory' => 'BusinessApplication',
                    'operatingSystem' => 'Web, Android, iOS',
                    'description' => 'WhatsApp and B2B/B2C sales CRM for Indian businesses with ad-to-revenue attribution and strict 80%/100% monthly lead cap protection.',
                    'url' => $baseUrl,
                    'image' => $baseUrl . '/assets/img/relxcrm-og.png',
                    'provider' => ['@id' => $baseUrl . '/#organization'],
                    'offers' => $offers,
                ],
                [
                    '@type' => 'FAQPage',
                    '@id' => $baseUrl . '/#faq',
                    'mainEntity' => $faqEntities,
                ],
            ],
        ];
    }
}
