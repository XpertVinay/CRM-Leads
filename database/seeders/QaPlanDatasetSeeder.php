<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Campaigns\Models\Campaign;
use App\Modules\FollowUps\Models\FollowUp;
use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Pipeline\Models\Pipeline;
use App\Modules\Pipeline\Models\PipelineStage;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Tenancy\Enums\TenantRole;
use App\Modules\Tenancy\Models\OrganizationSetting;
use App\Modules\Tenancy\Models\UserAccessLog;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tenancy\Services\RbacService;
use App\Modules\Tracking\Models\TrackingLink;
use App\Support\Security\DataEncrypter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Generates realistic, randomized QA datasets for every subscription plan tier
 * (Freemium, Starter, Gold) while strictly respecting each plan's quotas and
 * restrictions, plus global UserAccessLog telemetry for the Superadmin Heatmap.
 */
class QaPlanDatasetSeeder extends Seeder
{
    public const QA_PASSWORD = 'Password@123';

    public function run(): void
    {
        if (SubscriptionPlan::query()->count() === 0) {
            $this->call(SubscriptionPlanSeeder::class);
        }

        app(RbacService::class)->ensureSeeded();

        $encrypter = app(DataEncrypter::class);

        DB::transaction(function () use ($encrypter): void {
            $passwordHash = Hash::make(self::QA_PASSWORD);

            $superadmin = User::query()
                ->where('email_hash', $encrypter->blindIndex('superadmin@crm.local', 'email'))
                ->first() ?? new User();

            $superadmin->forceFill([
                'name' => 'Aarav Platform Superadmin',
                'email' => 'superadmin@crm.local',
                'phone' => '+919800000001',
                'locale' => 'en_IN',
                'password' => $passwordHash,
                'is_superadmin' => true,
                'email_verified_at' => now(),
            ])->save();

            $plans = SubscriptionPlan::query()->get()->keyBy('code');

            $specs = [
                'freemium' => [
                    'org_name' => 'QA Freemium Studio',
                    'org_slug' => 'qa-freemium-studio',
                    'prefix' => 'QAF',
                    'users' => [
                        ['name' => 'Freemium Owner', 'email' => 'qa.freemium@crm.local', 'role' => TenantRole::OrgAdmin->value],
                    ],
                    'campaigns_count' => 1,
                    'links_count' => 2,
                    'leads_count' => 9, // Plan limit: 10
                ],
                'starter' => [
                    'org_name' => 'QA Starter Agency',
                    'org_slug' => 'qa-starter-agency',
                    'prefix' => 'QAS',
                    'users' => [
                        ['name' => 'Starter Admin', 'email' => 'qa.starter.admin@crm.local', 'role' => TenantRole::OrgAdmin->value],
                        ['name' => 'Starter Rep', 'email' => 'qa.starter.rep@crm.local', 'role' => TenantRole::SalesRep->value],
                    ],
                    'campaigns_count' => 3,
                    'links_count' => 4,
                    'leads_count' => 22, // Plan limit: 25
                ],
                'gold' => [
                    'org_name' => 'QA Gold Enterprise',
                    'org_slug' => 'qa-gold-enterprise',
                    'prefix' => 'QAG',
                    'users' => [
                        ['name' => 'Gold Admin', 'email' => 'qa.gold.admin@crm.local', 'role' => TenantRole::OrgAdmin->value],
                        ['name' => 'Gold Manager', 'email' => 'qa.gold.manager@crm.local', 'role' => TenantRole::SalesManager->value],
                        ['name' => 'Gold Rep One', 'email' => 'qa.gold.rep1@crm.local', 'role' => TenantRole::SalesRep->value],
                        ['name' => 'Gold Rep Two', 'email' => 'qa.gold.rep2@crm.local', 'role' => TenantRole::SalesRep->value],
                        ['name' => 'Gold Auditor', 'email' => 'qa.gold.viewer@crm.local', 'role' => TenantRole::ReadOnly ->value],
                    ],
                    'campaigns_count' => 4,
                    'links_count' => 6,
                    'leads_count' => 48, // Plan limit: 75
                ],
            ];

            $seededContext = [];

            foreach ($specs as $planCode => $spec) {
                /** @var SubscriptionPlan $plan */
                $plan = $plans->get($planCode) ?? SubscriptionPlan::query()->where('code', $planCode)->firstOrFail();

                $org = Organization::query()->updateOrCreate(
                    ['slug' => $spec['org_slug']],
                    [
                        'name' => $spec['org_name'],
                        'currency' => 'INR',
                        'timezone' => 'Asia/Kolkata',
                        'status' => 'active',
                    ]
                );

                OrganizationSetting::withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
                    ['organization_id' => $org->id],
                    [
                        'duplicate_lead_strategy' => 'flag_and_link',
                        'capture_ip_address' => true,
                        'lead_reference_prefix' => $spec['prefix'],
                        'require_email' => false,
                        'require_company' => false,
                    ]
                );

                Subscription::query()->updateOrCreate(
                    ['razorpay_subscription_id' => 'sub_qa_' . $planCode . '_001'],
                    [
                        'organization_id' => $org->id,
                        'subscription_plan_id' => $plan->id,
                        'status' => 'active',
                        'razorpay_plan_id' => 'plan_qa_' . $planCode,
                        'razorpay_customer_id' => 'cust_qa_' . $planCode,
                        'base_amount_paise' => $plan->price_paise,
                        'discount_paise' => 0,
                        'initial_charge_paise' => $plan->price_paise,
                        'is_mandate_only' => false,
                        'currency' => $plan->currency,
                        'current_period_start' => now()->subDays(7),
                        'current_period_end' => now()->addDays(23),
                        'cancel_at_period_end' => false,
                        'metadata' => ['qa_dataset' => true, 'plan_code' => $planCode],
                    ]
                );

                // Strictly cap users to plan's user_limit
                $maxUsers = $plan->user_limit ?? count($spec['users']);
                $allowedUsers = array_slice($spec['users'], 0, $maxUsers);
                $orgUsers = [];
                foreach ($allowedUsers as $idx => $uSpec) {
                    $emailHash = $encrypter->blindIndex($uSpec['email'], 'email');
                    $user = User::query()->updateOrCreate(
                        ['email_hash' => $emailHash],
                        [
                            'name' => $uSpec['name'],
                            'email' => $uSpec['email'],
                            'phone' => '+919900' . str_pad((string) ($org->id * 100 + $idx), 6, '0', STR_PAD_LEFT),
                            'password' => $passwordHash,
                            'is_superadmin' => false,
                            'email_verified_at' => now(),
                        ]
                    );

                    $org->users()->syncWithoutDetaching([
                        $user->id => ['role' => $uSpec['role']],
                    ]);
                    $orgUsers[] = ['user' => $user, 'role' => $uSpec['role']];
                }

                $owner = $orgUsers[0]['user'];

                // Pipeline & Stages
                $pipeline = Pipeline::withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
                    ['organization_id' => $org->id, 'name' => 'QA Sales Pipeline'],
                    ['is_default' => true]
                );

                $stageNames = [
                    ['name' => 'New Inquiry', 'order_index' => 1, 'win_probability' => 15, 'category' => 'open', 'stale_days' => 7],
                    ['name' => 'Qualified', 'order_index' => 2, 'win_probability' => 45, 'category' => 'open', 'stale_days' => 7],
                    ['name' => 'Proposal Sent', 'order_index' => 3, 'win_probability' => 70, 'category' => 'open', 'stale_days' => 10],
                    ['name' => 'Closed Won', 'order_index' => 4, 'win_probability' => 100, 'category' => 'won', 'stale_days' => null],
                ];
                $stages = [];
                foreach ($stageNames as $st) {
                    $stages[] = PipelineStage::query()->updateOrCreate(
                        ['pipeline_id' => $pipeline->id, 'order_index' => $st['order_index']],
                        $st
                    );
                }

                // Strictly cap campaigns to plan's campaign_limit
                $campaignCount = $plan->campaign_limit !== null
                    ? min($spec['campaigns_count'], (int) $plan->campaign_limit)
                    : $spec['campaigns_count'];

                $platforms = ['facebook', 'instagram', 'google', 'linkedin', 'whatsapp'];
                $campaigns = [];
                for ($c = 1; $c <= $campaignCount; $c++) {
                    $platform = $platforms[($c - 1) % count($platforms)];
                    $campaigns[] = Campaign::withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
                        ['organization_id' => $org->id, 'name' => strtoupper($planCode) . " QA Campaign #{$c}"],
                        [
                            'description' => "QA {$planCode} campaign on {$platform}.",
                            'type' => 'paid_ads',
                            'platform' => $platform,
                            'budget' => random_int(10000, 95000),
                            'starts_at' => now()->subDays(20)->toDateString(),
                            'ends_at' => now()->addDays(40)->toDateString(),
                            'status' => 'active',
                            'created_by' => $owner->id,
                        ]
                    );
                }

                // Strictly cap tracking links to plan's tracking_link_limit
                $linkCount = $plan->tracking_link_limit !== null
                    ? min($spec['links_count'], (int) $plan->tracking_link_limit)
                    : $spec['links_count'];

                $links = [];
                for ($l = 1; $l <= $linkCount; $l++) {
                    $campaign = $campaigns[($l - 1) % count($campaigns)];
                    $assignee = $orgUsers[($l - 1) % count($orgUsers)]['user'];
                    $code = "qa-{$planCode}-link-{$l}";
                    $links[] = TrackingLink::withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
                        ['code' => $code],
                        [
                            'organization_id' => $org->id,
                            'campaign_id' => $campaign->id,
                            'slug' => $code,
                            'name' => strtoupper($planCode) . " Tracking Link #{$l}",
                            'destination_url' => "https://example.com/{$code}",
                            'channel' => 'social',
                            'source' => $campaign->platform,
                            'medium' => 'cpc',
                            'utm_source' => $campaign->platform,
                            'utm_medium' => 'cpc',
                            'utm_campaign' => $code,
                            'ad_spend' => random_int(2500, 25000),
                            'assigned_user_id' => $assignee->id,
                            'is_active' => true,
                        ]
                    );
                }

                // Strictly cap leads to plan's lead_limit
                $leadCount = $plan->lead_limit !== null
                    ? min($spec['leads_count'], (int) $plan->lead_limit)
                    : $spec['leads_count'];

                $cities = ['Mumbai', 'Bengaluru', 'Delhi', 'Pune', 'Hyderabad', 'Chennai', 'Ahmedabad', 'Jaipur'];
                $statuses = ['new', 'contacted', 'qualified', 'converted'];
                $priorities = ['low', 'medium', 'high'];

                $firstLead = null;
                for ($i = 1; $i <= $leadCount; $i++) {
                    $ref = sprintf('%s-QA-%04d', $spec['prefix'], $i);
                    $assignee = $orgUsers[($i - 1) % count($orgUsers)]['user'];
                    $campaign = $campaigns[($i - 1) % count($campaigns)];
                    $link = $links[($i - 1) % count($links)];
                    $city = $cities[array_rand($cities)];
                    $status = $statuses[array_rand($statuses)];

                    $lead = Lead::withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
                        ['organization_id' => $org->id, 'lead_reference' => $ref],
                        [
                            'campaign_id' => $campaign->id,
                            'tracking_link_id' => $link->id,
                            'type' => $i % 2 === 0 ? 'B2B' : 'B2C',
                            'status' => $status,
                            'priority' => $priorities[array_rand($priorities)],
                            'first_name' => 'QA' . ucfirst($planCode),
                            'last_name' => 'Lead' . $i,
                            'email' => "qa.{$planCode}.lead{$i}@example.test",
                            'phone' => '+9197' . str_pad((string) ($org->id * 1000 + $i), 8, '0', STR_PAD_LEFT),
                            'company_name' => $i % 2 === 0 ? "QA Enterprise {$i} Pvt Ltd" : null,
                            'location' => $city,
                            'requirement' => "Sample {$planCode} plan QA inquiry #{$i}.",
                            'source' => $campaign->platform,
                            'assigned_user_id' => $assignee->id,
                        ]
                    );
                    $firstLead ??= $lead;
                }

                // Seed a QA Contact, 2 sample Deals and Follow-ups per QA org
                $qaContactEmail = "qa.{$planCode}.contact@example.test";
                $qaContact = Contact::withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
                    ['organization_id' => $org->id, 'email_hash' => $encrypter->blindIndex($qaContactEmail, 'email')],
                    [
                        'first_name' => 'QA',
                        'last_name' => ucfirst($planCode) . ' Contact',
                        'email' => $qaContactEmail,
                        'phone' => '+919700000' . str_pad((string) $org->id, 3, '0', STR_PAD_LEFT),
                        'preferred_channel' => 'whatsapp',
                    ]
                );

                for ($d = 1; $d <= 2; $d++) {
                    $stage = $stages[$d % count($stages)];
                    Deal::withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
                        ['organization_id' => $org->id, 'title' => strtoupper($planCode) . " QA Deal #{$d}"],
                        [
                            'pipeline_id' => $pipeline->id,
                            'pipeline_stage_id' => $stage->id,
                            'contact_id' => $qaContact->id,
                            'assigned_user_id' => $owner->id,
                            'amount' => random_int(25000, 250000),
                            'currency' => 'INR',
                            'expected_close_date' => now()->addDays(10 * $d)->toDateString(),
                            'stage_entered_at' => now()->subDays($d * 2),
                        ]
                    );

                    if ($firstLead !== null) {
                        FollowUp::withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
                            [
                                'organization_id' => $org->id,
                                'lead_id' => $firstLead->id,
                                'type' => $d === 1 ? 'call' : 'whatsapp',
                                'status' => 'pending',
                            ],
                            [
                                'assigned_user_id' => $owner->id,
                                'created_by_user_id' => $owner->id,
                                'due_at' => now()->addDays($d),
                                'notes' => "QA follow-up task #{$d} for {$spec['org_name']}.",
                            ]
                        );
                    }
                }

                $seededContext[] = ['org' => $org, 'users' => $orgUsers];
            }

            $this->seedHeatmapTelemetry($seededContext);
        });

        app(RbacService::class)->flushCache();
    }

    /**
     * @param  array<int, array{org: Organization, users: array<int, array{user: User, role: string}>}>  $seededContext
     */
    private function seedHeatmapTelemetry(array $seededContext): void
    {
        if (UserAccessLog::query()->where('metadata->qa_dataset', true)->exists()) {
            return;
        }

        $geoPoints = [
            ['country' => 'India', 'code' => 'IN', 'region' => 'Maharashtra', 'city' => 'Mumbai', 'lat' => 19.0760, 'lon' => 72.8777, 'ip' => '103.21.244.10'],
            ['country' => 'India', 'code' => 'IN', 'region' => 'Karnataka', 'city' => 'Bengaluru', 'lat' => 12.9716, 'lon' => 77.5946, 'ip' => '103.21.244.22'],
            ['country' => 'India', 'code' => 'IN', 'region' => 'Delhi', 'city' => 'New Delhi', 'lat' => 28.6139, 'lon' => 77.2090, 'ip' => '103.21.244.35'],
            ['country' => 'United States', 'code' => 'US', 'region' => 'California', 'city' => 'San Francisco', 'lat' => 37.7749, 'lon' => -122.4194, 'ip' => '198.51.100.14'],
            ['country' => 'United States', 'code' => 'US', 'region' => 'New York', 'city' => 'New York', 'lat' => 40.7128, 'lon' => -74.0060, 'ip' => '198.51.100.88'],
            ['country' => 'United Kingdom', 'code' => 'GB', 'region' => 'England', 'city' => 'London', 'lat' => 51.5072, 'lon' => -0.1276, 'ip' => '203.0.113.19'],
            ['country' => 'Singapore', 'code' => 'SG', 'region' => 'Central', 'city' => 'Singapore', 'lat' => 1.3521, 'lon' => 103.8198, 'ip' => '203.0.113.45'],
            ['country' => 'United Arab Emirates', 'code' => 'AE', 'region' => 'Dubai', 'city' => 'Dubai', 'lat' => 25.2048, 'lon' => 55.2708, 'ip' => '192.0.2.77'],
            ['country' => 'Germany', 'code' => 'DE', 'region' => 'Hesse', 'city' => 'Frankfurt', 'lat' => 50.1109, 'lon' => 8.6821, 'ip' => '192.0.2.91'],
        ];

        $devices = [
            ['device_type' => 'Desktop', 'os' => 'macOS', 'browser' => 'Chrome'],
            ['device_type' => 'Desktop', 'os' => 'Windows', 'browser' => 'Edge'],
            ['device_type' => 'Mobile', 'os' => 'iOS', 'browser' => 'Safari'],
            ['device_type' => 'Mobile', 'os' => 'Android', 'browser' => 'Chrome'],
            ['device_type' => 'Tablet', 'os' => 'iOS', 'browser' => 'Safari'],
            ['device_type' => 'API Client', 'os' => 'Linux', 'browser' => 'Postman / cURL'],
        ];

        $identifierTypes = ['email', 'session_id', 'device_fingerprint', 'api_token', 'ip_hash'];

        for ($i = 0; $i < 60; $i++) {
            $ctx = $seededContext[$i % count($seededContext)];
            $org = $ctx['org'];
            $uInfo = $ctx['users'][$i % count($ctx['users'])];
            $user = $uInfo['user'];

            $geo = $geoPoints[array_rand($geoPoints)];
            $dev = $devices[array_rand($devices)];
            $idType = $identifierTypes[array_rand($identifierTypes)];
            $isFailed = $i % 9 === 0;
            $status = $isFailed ? ($i % 18 === 0 ? 'blocked' : 'failed') : 'success';
            $eventType = $isFailed ? 'login_failed' : ($dev['device_type'] === 'API Client' ? 'api_access' : 'login');
            $fp = 'fp_' . substr(md5($user->email . $dev['os'] . $dev['browser']), 0, 14);
            $sid = 'sess_' . substr(md5($user->id . '-' . $i), 0, 12);

            $idValue = match ($idType) {
                'email' => $user->email,
                'session_id' => $sid,
                'device_fingerprint' => $fp,
                'api_token' => 'crm_qa_tok_' . substr(md5((string) $org->id), 0, 8),
                default => substr(hash('sha256', $geo['ip']), 0, 20),
            };

            UserAccessLog::query()->create([
                'user_id' => $user->id,
                'organization_id' => $org->id,
                'user_name' => $user->name,
                'user_email' => $user->email,
                'user_role' => $uInfo['role'],
                'event_type' => $eventType,
                'auth_method' => $dev['device_type'] === 'API Client' ? 'api_token' : 'web_session',
                'status' => $status,
                'request_path' => $dev['device_type'] === 'API Client' ? '/api/v1/leads' : '/login',
                'ip_address' => $geo['ip'],
                'country' => $geo['country'],
                'country_code' => $geo['code'],
                'region' => $geo['region'],
                'city' => $geo['city'],
                'latitude' => $geo['lat'],
                'longitude' => $geo['lon'],
                'timezone' => 'Asia/Kolkata',
                'device_type' => $dev['device_type'],
                'os' => $dev['os'],
                'browser' => $dev['browser'],
                'user_agent' => "Mozilla/5.0 ({$dev['os']}) {$dev['browser']}/120.0",
                'identifier_type' => $idType,
                'identifier_value' => $idValue,
                'session_id' => $sid,
                'device_fingerprint' => $fp,
                'ip_hash' => substr(hash('sha256', $geo['ip']), 0, 32),
                'metadata' => ['qa_dataset' => true],
                'accessed_at' => now()->subHours(random_int(1, 300)),
            ]);
        }
    }
}
