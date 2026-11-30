<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Campaigns\Models\Campaign;
use App\Modules\Pipeline\Models\Pipeline;
use App\Modules\Pipeline\Models\PipelineStage;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Tenancy\Enums\TenantRole;
use App\Modules\Tenancy\Models\ApiToken;
use App\Modules\Tenancy\Models\OrganizationSetting;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tenancy\Services\RbacService;
use App\Modules\Tracking\Models\TrackingLink;
use App\Support\Security\DataEncrypter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * High-speed, chunked million-row seeder for load/performance benchmarking
 * and multi-tenant isolation verification across all core CRM tables.
 *
 * Default scale (1.0) generates ~2,050,000 rows across 3 isolated tenants:
 *   - 50,000 accounts
 *   - 150,000 contacts
 *   - 150,000 deals
 *   - 500,000 leads
 *   - 400,000 link_clicks
 *   - 300,000 touchpoints
 *   - 200,000 activities
 *   - 150,000 follow_ups
 *   - 100,000 audit_logs
 *   - 50,000 user_access_logs
 */
class MillionScaleVerificationSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'Password@123';

    public const TENANT_SPECS = [
        'alpha' => [
            'uuid' => '22222222-2222-4222-8222-222222222201',
            'name' => 'Scale Alpha Corp',
            'slug' => 'scale-alpha',
            'prefix' => 'SCA',
            'admin_email' => 'scale.alpha.admin@crm.local',
            'manager_email' => 'scale.alpha.manager@crm.local',
            'rep_email' => 'scale.alpha.rep@crm.local',
            'viewer_email' => 'scale.alpha.viewer@crm.local',
            'api_token' => 'crm_scale_alpha_token_001',
            'canary_email' => 'canary.alpha@scale.test',
            'canary_phone' => '+919999111101',
            'canary_account' => 'Alpha Canary Enterprise',
        ],
        'beta' => [
            'uuid' => '22222222-2222-4222-8222-222222222202',
            'name' => 'Scale Beta Industries',
            'slug' => 'scale-beta',
            'prefix' => 'SCB',
            'admin_email' => 'scale.beta.admin@crm.local',
            'manager_email' => 'scale.beta.manager@crm.local',
            'rep_email' => 'scale.beta.rep@crm.local',
            'viewer_email' => 'scale.beta.viewer@crm.local',
            'api_token' => 'crm_scale_beta_token_002',
            'canary_email' => 'canary.beta@scale.test',
            'canary_phone' => '+919999222202',
            'canary_account' => 'Beta Canary Logistics',
        ],
        'gamma' => [
            'uuid' => '22222222-2222-4222-8222-222222222203',
            'name' => 'Scale Gamma Retail',
            'slug' => 'scale-gamma',
            'prefix' => 'SCG',
            'admin_email' => 'scale.gamma.admin@crm.local',
            'manager_email' => 'scale.gamma.manager@crm.local',
            'rep_email' => 'scale.gamma.rep@crm.local',
            'viewer_email' => 'scale.gamma.viewer@crm.local',
            'api_token' => 'crm_scale_gamma_token_003',
            'canary_email' => 'canary.gamma@scale.test',
            'canary_phone' => '+919999333303',
            'canary_account' => 'Gamma Canary Systems',
        ],
    ];

    private float $scale = 1.0;

    private int $chunkSize = 1500;

    private bool $wipeExistingScale = false;

    private bool $resumeRemaining = false;

    /** @var callable|null */
    private $progressCallback = null;

    public function configure(float $scale = 1.0, int $chunkSize = 1500, bool $wipeExistingScale = false, ?callable $progressCallback = null, bool $resumeRemaining = false): self
    {
        $this->scale = max(0.001, $scale);
        $this->chunkSize = max(100, min(1500, $chunkSize));
        $this->wipeExistingScale = $wipeExistingScale;
        $this->progressCallback = $progressCallback;
        $this->resumeRemaining = $resumeRemaining;

        return $this;
    }

    public function run(): void
    {
        if (SubscriptionPlan::query()->count() === 0) {
            $this->call(SubscriptionPlanSeeder::class);
        }

        app(RbacService::class)->ensureSeeded();

        $envScale = getenv('CRM_SEED_SCALE');
        if ($envScale !== false && is_numeric($envScale) && $this->scale === 1.0) {
            $this->scale = max(0.001, (float) $envScale);
        }

        DB::disableQueryLog();
        $driver = DB::connection()->getDriverName();

        $contexts = $this->provisionTenants();

        if ($this->wipeExistingScale) {
            $this->wipeScaleRows(array_column($contexts, 'org_id'));
        }

        $pools = $this->buildEncryptedPools(app(DataEncrypter::class));

        $counts = [
            'accounts' => max(3, (int) round(50_000 * $this->scale)),
            'contacts' => max(6, (int) round(150_000 * $this->scale)),
            'deals' => max(6, (int) round(150_000 * $this->scale)),
            'leads' => max(12, (int) round(500_000 * $this->scale)),
            'link_clicks' => max(9, (int) round(400_000 * $this->scale)),
            'touchpoints' => max(9, (int) round(300_000 * $this->scale)),
            'activities' => max(6, (int) round(200_000 * $this->scale)),
            'follow_ups' => max(6, (int) round(150_000 * $this->scale)),
            'audit_logs' => max(6, (int) round(100_000 * $this->scale)),
            'user_access_logs' => max(6, (int) round(50_000 * $this->scale)),
        ];

        $this->log(sprintf(
            'Starting MillionScaleVerificationSeeder (scale=%.3f, chunk=%d, total_target=%s rows)',
            $this->scale,
            $this->chunkSize,
            number_format(array_sum($counts))
        ));

        try {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
                DB::statement('SET UNIQUE_CHECKS=0');
            }

            if ($this->resumeRemaining) {
                $accountRanges = $this->existingRanges('accounts', $contexts);
                $contactRanges = $this->existingRanges('contacts', $contexts);
                $dealRanges = $this->existingRanges('deals', $contexts);
                $leadRanges = $this->existingRanges('leads', $contexts);
                DB::table('link_clicks')->whereIn('organization_id', array_column($contexts, 'org_id'))->delete();
            } else {
                $accountRanges = $this->seedAccounts($contexts, $pools, $counts['accounts']);
                $contactRanges = $this->seedContacts($contexts, $pools, $counts['contacts'], $accountRanges);
                $dealRanges = $this->seedDeals($contexts, $counts['deals'], $accountRanges, $contactRanges);
                $leadRanges = $this->seedLeads($contexts, $pools, $counts['leads'], $accountRanges, $contactRanges, $dealRanges);
            }
            $clickRanges = $this->seedLinkClicks($contexts, $counts['link_clicks']);
            $this->seedTouchpoints($contexts, $counts['touchpoints'], $clickRanges, $leadRanges, $contactRanges, $dealRanges);
            $this->seedActivities($contexts, $counts['activities'], $leadRanges, $dealRanges);
            $this->seedFollowUps($contexts, $counts['follow_ups'], $leadRanges);
            $this->seedAuditLogs($contexts, $counts['audit_logs'], $leadRanges);
            $this->seedUserAccessLogs($contexts, $counts['user_access_logs']);
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET UNIQUE_CHECKS=1');
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        app(RbacService::class)->flushCache();
        $this->log('MillionScaleVerificationSeeder completed successfully.');
    }

    /**
     * @return array<int, array{
     *   key: string,
     *   org_id: int,
     *   prefix: string,
     *   user_ids: array<int, int>,
     *   admin_id: int,
     *   pipeline_id: int,
     *   stage_ids: array<int, int>,
     *   campaign_ids: array<int, int>,
     *   tracking_link_ids: array<int, int>,
     *   canary_email: string,
     *   canary_phone: string,
     *   canary_account: string
     * }>
     */
    private function provisionTenants(): array
    {
        $passwordHash = Hash::make(self::DEFAULT_PASSWORD);
        $goldPlan = SubscriptionPlan::query()->where('code', 'gold')->first()
            ?? SubscriptionPlan::query()->firstOrFail();
        $encrypter = app(DataEncrypter::class);

        $contexts = [];

        foreach (self::TENANT_SPECS as $key => $spec) {
            $org = Organization::query()->updateOrCreate(
                ['slug' => $spec['slug']],
                [
                    'uuid' => $spec['uuid'],
                    'name' => $spec['name'],
                    'registration_identifier' => 'CIN-SCALE-'.strtoupper($key),
                    'primary_contact_email' => $spec['admin_email'],
                    'status' => 'active',
                    'timezone' => 'Asia/Kolkata',
                    'currency' => 'INR',
                    'settings' => ['scale_verification' => true],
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
                ['razorpay_subscription_id' => 'sub_scale_'.$key.'_001'],
                [
                    'organization_id' => $org->id,
                    'subscription_plan_id' => $goldPlan->id,
                    'status' => 'active',
                    'razorpay_plan_id' => 'plan_scale_gold',
                    'razorpay_customer_id' => 'cust_scale_'.$key,
                    'base_amount_paise' => $goldPlan->price_paise ?? 499900,
                    'discount_paise' => 0,
                    'initial_charge_paise' => $goldPlan->price_paise ?? 499900,
                    'is_mandate_only' => false,
                    'currency' => $goldPlan->currency ?? 'INR',
                    'current_period_start' => now()->subDays(30),
                    'current_period_end' => now()->addDays(335),
                    'cancel_at_period_end' => false,
                ]
            );

            $roleMap = [
                ['email' => $spec['admin_email'], 'name' => ucfirst($key).' Scale Admin', 'role' => TenantRole::OrgAdmin->value],
                ['email' => $spec['manager_email'], 'name' => ucfirst($key).' Scale Manager', 'role' => TenantRole::SalesManager->value],
                ['email' => $spec['rep_email'], 'name' => ucfirst($key).' Scale Rep', 'role' => TenantRole::SalesRep->value],
                ['email' => $spec['viewer_email'], 'name' => ucfirst($key).' Scale Auditor', 'role' => TenantRole::ReadOnly->value],
            ];

            $userIds = [];
            $adminId = null;

            foreach ($roleMap as $idx => $uSpec) {
                $user = User::query()->whereBlindIndex('email_hash', $uSpec['email'], 'email')->first() ?? new User();
                $user->forceFill([
                    'name' => $uSpec['name'],
                    'email' => $uSpec['email'],
                    'phone' => '+919888'.str_pad((string) ($org->id * 10 + $idx), 6, '0', STR_PAD_LEFT),
                    'locale' => 'en_IN',
                    'email_verified_at' => now()->subDays(5),
                    'password' => $passwordHash,
                    'is_superadmin' => false,
                ]);
                $user->save();

                $org->users()->syncWithoutDetaching([
                    $user->id => [
                        'role' => $uSpec['role'],
                    ],
                ]);

                $userIds[] = $user->id;
                if ($idx === 0) {
                    $adminId = $user->id;
                }
            }

            ApiToken::query()->withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
                ['token_hash' => hash('sha256', $spec['api_token'])],
                [
                    'organization_id' => $org->id,
                    'user_id' => $adminId,
                    'name' => 'Scale Verification Token ('.strtoupper($key).')',
                    'token_prefix' => substr($spec['api_token'], 0, 12),
                    'abilities' => ['*'],
                    'expires_at' => now()->addYear(),
                ]
            );

            $pipeline = Pipeline::withoutGlobalScope(OrganizationScope::class)->firstOrCreate(
                ['organization_id' => $org->id, 'name' => 'Scale B2B/B2C Pipeline'],
                ['is_default' => true]
            );

            $stageNames = ['New Inquiry', 'Qualified', 'Proposal Sent', 'Negotiation', 'Closed Won'];
            $stageIds = [];
            foreach ($stageNames as $pos => $stageName) {
                $stage = PipelineStage::query()->firstOrCreate(
                    ['pipeline_id' => $pipeline->id, 'name' => $stageName],
                    [
                        'position' => $pos + 1,
                        'probability' => min(100, ($pos + 1) * 20),
                        'is_won' => $stageName === 'Closed Won',
                        'is_lost' => false,
                    ]
                );
                $stageIds[] = $stage->id;
            }

            $campaignIds = [];
            for ($c = 1; $c <= 3; $c++) {
                $campaign = Campaign::withoutGlobalScope(OrganizationScope::class)->firstOrCreate(
                    ['organization_id' => $org->id, 'name' => ucfirst($key)." Scale Campaign #{$c}"],
                    [
                        'type' => ['paid_ads', 'search', 'whatsapp'][$c - 1],
                        'platform' => ['meta', 'google', 'whatsapp'][$c - 1],
                        'status' => 'active',
                        'budget' => 250000 * $c,
                        'created_by' => $adminId,
                    ]
                );
                $campaignIds[] = $campaign->id;
            }

            $trackingLinkIds = [];
            foreach ($campaignIds as $idx => $campaignId) {
                $slug = "scale-{$key}-link-".($idx + 1);
                $code = strtoupper($spec['prefix']).'L'.($idx + 1);
                $link = TrackingLink::withoutGlobalScope(OrganizationScope::class)->firstOrCreate(
                    ['slug' => $slug],
                    [
                        'organization_id' => $org->id,
                        'campaign_id' => $campaignId,
                        'code' => $code,
                        'name' => ucfirst($key).' Scale Link '.($idx + 1),
                        'destination_url' => 'https://example.test/landing/'.$slug,
                        'channel' => ['ad', 'ad', 'whatsapp'][$idx],
                        'source' => ['facebook', 'google', 'whatsapp'][$idx],
                        'medium' => 'cpc',
                        'utm_source' => ['facebook', 'google', 'whatsapp'][$idx],
                        'utm_medium' => 'cpc',
                        'utm_campaign' => $slug,
                        'is_active' => true,
                        'assigned_user_id' => $adminId,
                    ]
                );
                $trackingLinkIds[] = $link->id;
            }

            $contexts[] = [
                'key' => $key,
                'org_id' => (int) $org->id,
                'prefix' => $spec['prefix'],
                'user_ids' => $userIds,
                'admin_id' => (int) $adminId,
                'pipeline_id' => (int) $pipeline->id,
                'stage_ids' => $stageIds,
                'campaign_ids' => $campaignIds,
                'tracking_link_ids' => $trackingLinkIds,
                'canary_email' => $spec['canary_email'],
                'canary_phone' => $spec['canary_phone'],
                'canary_account' => $spec['canary_account'],
                'canary_email_hash' => $encrypter->blindIndex($spec['canary_email'], 'email'),
                'canary_phone_hash' => $encrypter->blindIndex($spec['canary_phone'], 'phone'),
                'canary_phone_tail_hash' => $encrypter->blindIndex(substr(preg_replace('/\D+/', '', $spec['canary_phone']) ?: '', -10), 'phone_tail'),
                'canary_account_hash' => $encrypter->blindIndex($spec['canary_account'], 'default'),
            ];
        }

        return $contexts;
    }

    /**
     * @param array<int, int> $orgIds
     */
    private function wipeScaleRows(array $orgIds): void
    {
        if (empty($orgIds)) {
            return;
        }

        $this->log('Wiping previous scale-tenant data for org IDs: '.implode(', ', $orgIds));
        $tables = [
            'user_access_logs',
            'audit_logs',
            'follow_ups',
            'activities',
            'touchpoints',
            'link_clicks',
            'leads',
            'deals',
            'contacts',
            'accounts',
        ];

        foreach ($tables as $table) {
            DB::table($table)->whereIn('organization_id', $orgIds)->delete();
        }
    }

    /**
     * Pre-compute encrypted string pools so millions of rows can be bulk-inserted
     * with valid AES-256-CBC ciphertexts and matching blind indexes at ~100k+ rows/s.
     *
     * @return array<string, mixed>
     */
    private function buildEncryptedPools(DataEncrypter $encrypter): array
    {
        $firstNames = ['Aarav', 'Vivaan', 'Aditya', 'Vihaan', 'Arjun', 'Sai', 'Reyansh', 'Ayaan', 'Krishna', 'Ishaan', 'Diya', 'Ananya', 'Saanvi', 'Aadhya', 'Kavya', 'Meera', 'Priya', 'Rohan', 'Neha', 'Vikram'];
        $lastNames = ['Sharma', 'Verma', 'Patel', 'Reddy', 'Nair', 'Iyer', 'Gupta', 'Mehta', 'Malhotra', 'Singh', 'Joshi', 'Kulkarni', 'Desai', 'Rao', 'Chopra'];
        $cities = ['Bengaluru, KA', 'Mumbai, MH', 'Delhi, DL', 'Hyderabad, TS', 'Chennai, TN', 'Pune, MH', 'Ahmedabad, GJ', 'Kolkata, WB'];
        $companies = ['Apex Technologies', 'Vertex Solutions', 'Nimbus Cloud', 'Orion Logistics', 'Zenith Retail', 'Pulse Analytics', 'Quantum Systems', 'Meridian Corp', 'Stratos Digital', 'Vanguard Health'];
        $titles = ['VP Engineering', 'Head of Growth', 'Procurement Lead', 'Operations Director', 'CTO', 'Founder', 'Marketing Manager', 'Sales Director'];
        $requirements = [
            'Looking for enterprise B2B+B2C CRM rollout for 150 seats.',
            'Need WhatsApp coexistence and multi-touch attribution.',
            'Evaluating annual plan with custom fields and API webhooks.',
            'Migrating 50k contacts from legacy spreadsheet.',
        ];

        $encFirst = array_map(fn ($v) => $encrypter->encryptString($v), $firstNames);
        $encLast = array_map(fn ($v) => $encrypter->encryptString($v), $lastNames);
        $encCities = array_map(fn ($v) => $encrypter->encryptString($v), $cities);
        $encTitles = array_map(fn ($v) => $encrypter->encryptString($v), $titles);
        $encReqs = array_map(fn ($v) => $encrypter->encryptString($v), $requirements);

        $accountPool = [];
        for ($i = 0; $i < 200; $i++) {
            $name = $companies[$i % count($companies)].' Unit '.($i + 1);
            $domain = 'unit'.($i + 1).'.example.test';
            $accountPool[] = [
                'name' => $encrypter->encryptString($name),
                'name_hash' => $encrypter->blindIndex($name, 'default'),
                'domain' => $encrypter->encryptString($domain),
            ];
        }

        $identityPool = [];
        for ($i = 0; $i < 500; $i++) {
            $email = "prospect{$i}@scale-pool.test";
            $phone = '+9197'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT);
            $tail = substr(preg_replace('/\D+/', '', $phone) ?: '', -10);
            $identityPool[] = [
                'email' => $encrypter->encryptString($email),
                'email_hash' => $encrypter->blindIndex($email, 'email'),
                'phone' => $encrypter->encryptString($phone),
                'phone_hash' => $encrypter->blindIndex($phone, 'phone'),
                'phone_tail_hash' => $encrypter->blindIndex($tail, 'phone_tail'),
            ];
        }

        return [
            'first_names' => $encFirst,
            'last_names' => $encLast,
            'cities' => $encCities,
            'titles' => $encTitles,
            'requirements' => $encReqs,
            'accounts' => $accountPool,
            'identities' => $identityPool,
            'encrypter' => $encrypter,
        ];
    }

    /**
     * @return array<int, array{min: int, max: int}>
     */
    private function seedAccounts(array $contexts, array $pools, int $total): array
    {
        $this->log("Seeding {$total} accounts...");
        $encrypter = $pools['encrypter'];
        $industries = ['SaaS', 'E-Commerce', 'Fintech', 'Healthcare', 'Logistics', 'Manufacturing'];
        $now = now()->format('Y-m-d H:i:s');
        $ranges = [];

        $perTenant = (int) ceil($total / count($contexts));
        foreach ($contexts as $ctx) {
            $startId = ((int) DB::table('accounts')->max('id')) + 1;
            $rows = [];

            // Deterministic canary account per tenant
            $rows[] = [
                'organization_id' => $ctx['org_id'],
                'name' => $encrypter->encryptString($ctx['canary_account']),
                'name_hash' => $ctx['canary_account_hash'],
                'domain' => $encrypter->encryptString($ctx['key'].'-canary.scale.test'),
                'industry' => 'SaaS',
                'annual_revenue' => 25000000.00,
                'employee_count' => 450,
                'billing_address' => null,
                'custom_fields' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            for ($i = 1; $i < $perTenant; $i++) {
                $acc = $pools['accounts'][$i % count($pools['accounts'])];
                $rows[] = [
                    'organization_id' => $ctx['org_id'],
                    'name' => $acc['name'],
                    'name_hash' => $acc['name_hash'],
                    'domain' => $acc['domain'],
                    'industry' => $industries[$i % count($industries)],
                    'annual_revenue' => (($i % 50) + 1) * 100000.00,
                    'employee_count' => (($i % 200) + 5),
                    'billing_address' => null,
                    'custom_fields' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) >= $this->chunkSize) {
                    DB::table('accounts')->insert($rows);
                    $rows = [];
                }
            }

            if (! empty($rows)) {
                DB::table('accounts')->insert($rows);
            }

            $endId = (int) DB::table('accounts')->where('organization_id', $ctx['org_id'])->max('id');
            $ranges[$ctx['org_id']] = ['min' => $startId, 'max' => max($startId, $endId)];
        }

        return $ranges;
    }

    /**
     * @return array<int, array{min: int, max: int}>
     */
    private function seedContacts(array $contexts, array $pools, int $total, array $accountRanges): array
    {
        $this->log("Seeding {$total} contacts...");
        $encrypter = $pools['encrypter'];
        $channels = ['whatsapp', 'email', 'phone'];
        $now = now()->format('Y-m-d H:i:s');
        $ranges = [];

        $perTenant = (int) ceil($total / count($contexts));
        foreach ($contexts as $ctx) {
            $startId = ((int) DB::table('contacts')->max('id')) + 1;
            $accMin = $accountRanges[$ctx['org_id']]['min'];
            $accMax = $accountRanges[$ctx['org_id']]['max'];
            $accSpan = max(1, $accMax - $accMin + 1);
            $rows = [];

            // Deterministic canary contact
            $rows[] = [
                'organization_id' => $ctx['org_id'],
                'account_id' => $accMin,
                'first_name' => $encrypter->encryptString(ucfirst($ctx['key']).' Canary'),
                'last_name' => $encrypter->encryptString('Contact'),
                'email' => $encrypter->encryptString($ctx['canary_email']),
                'email_hash' => $ctx['canary_email_hash'],
                'phone' => $encrypter->encryptString($ctx['canary_phone']),
                'phone_hash' => $ctx['canary_phone_hash'],
                'job_title' => $pools['titles'][0],
                'preferred_channel' => 'whatsapp',
                'custom_fields' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            for ($i = 1; $i < $perTenant; $i++) {
                $idItem = $pools['identities'][$i % count($pools['identities'])];
                $rows[] = [
                    'organization_id' => $ctx['org_id'],
                    'account_id' => $accMin + ($i % $accSpan),
                    'first_name' => $pools['first_names'][$i % count($pools['first_names'])],
                    'last_name' => $pools['last_names'][$i % count($pools['last_names'])],
                    'email' => $idItem['email'],
                    'email_hash' => $idItem['email_hash'],
                    'phone' => $idItem['phone'],
                    'phone_hash' => $idItem['phone_hash'],
                    'job_title' => $pools['titles'][$i % count($pools['titles'])],
                    'preferred_channel' => $channels[$i % 3],
                    'custom_fields' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) >= $this->chunkSize) {
                    DB::table('contacts')->insert($rows);
                    $rows = [];
                }
            }

            if (! empty($rows)) {
                DB::table('contacts')->insert($rows);
            }

            $endId = (int) DB::table('contacts')->where('organization_id', $ctx['org_id'])->max('id');
            $ranges[$ctx['org_id']] = ['min' => $startId, 'max' => max($startId, $endId)];
        }

        return $ranges;
    }

    /**
     * @return array<int, array{min: int, max: int}>
     */
    private function seedDeals(array $contexts, int $total, array $accountRanges, array $contactRanges): array
    {
        $this->log("Seeding {$total} deals...");
        $now = now()->format('Y-m-d H:i:s');
        $closeDate = now()->addDays(30)->format('Y-m-d');
        $ranges = [];

        $perTenant = (int) ceil($total / count($contexts));
        foreach ($contexts as $ctx) {
            $startId = ((int) DB::table('deals')->max('id')) + 1;
            $accMin = $accountRanges[$ctx['org_id']]['min'];
            $accSpan = max(1, $accountRanges[$ctx['org_id']]['max'] - $accMin + 1);
            $conMin = $contactRanges[$ctx['org_id']]['min'];
            $conSpan = max(1, $contactRanges[$ctx['org_id']]['max'] - $conMin + 1);
            $stageCount = count($ctx['stage_ids']);
            $userCount = count($ctx['user_ids']);
            $rows = [];

            for ($i = 0; $i < $perTenant; $i++) {
                $stageIdx = $i % $stageCount;
                $isWon = $stageIdx === ($stageCount - 1);
                $rows[] = [
                    'organization_id' => $ctx['org_id'],
                    'pipeline_id' => $ctx['pipeline_id'],
                    'pipeline_stage_id' => $ctx['stage_ids'][$stageIdx],
                    'contact_id' => $conMin + ($i % $conSpan),
                    'account_id' => $accMin + ($i % $accSpan),
                    'assigned_user_id' => $ctx['user_ids'][$i % $userCount],
                    'title' => strtoupper($ctx['key'])." Enterprise Deal #{$i}",
                    'amount' => (($i % 100) + 1) * 5000.00,
                    'currency' => 'INR',
                    'expected_close_date' => $closeDate,
                    'stage_entered_at' => $now,
                    'closed_at' => $isWon ? $now : null,
                    'lost_reason' => null,
                    'is_stale' => ($i % 15 === 0) ? 1 : 0,
                    'custom_fields' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) >= $this->chunkSize) {
                    DB::table('deals')->insert($rows);
                    $rows = [];
                }
            }

            if (! empty($rows)) {
                DB::table('deals')->insert($rows);
            }

            $endId = (int) DB::table('deals')->where('organization_id', $ctx['org_id'])->max('id');
            $ranges[$ctx['org_id']] = ['min' => $startId, 'max' => max($startId, $endId)];
        }

        return $ranges;
    }

    /**
     * @return array<int, array{min: int, max: int}>
     */
    private function seedLeads(array $contexts, array $pools, int $total, array $accountRanges, array $contactRanges, array $dealRanges): array
    {
        $this->log("Seeding {$total} leads...");
        $encrypter = $pools['encrypter'];
        $statuses = ['new', 'contacted', 'interested', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost', 'converted'];
        $priorities = ['low', 'medium', 'high', 'urgent'];
        $sources = ['tracking_link', 'whatsapp', 'direct', 'import', 'api'];
        $now = now()->format('Y-m-d H:i:s');
        $ranges = [];

        $perTenant = (int) ceil($total / count($contexts));
        foreach ($contexts as $ctx) {
            $startId = ((int) DB::table('leads')->max('id')) + 1;
            $accMin = $accountRanges[$ctx['org_id']]['min'];
            $accSpan = max(1, $accountRanges[$ctx['org_id']]['max'] - $accMin + 1);
            $conMin = $contactRanges[$ctx['org_id']]['min'];
            $conSpan = max(1, $contactRanges[$ctx['org_id']]['max'] - $conMin + 1);
            $dealMin = $dealRanges[$ctx['org_id']]['min'];
            $dealSpan = max(1, $dealRanges[$ctx['org_id']]['max'] - $dealMin + 1);
            $userCount = count($ctx['user_ids']);
            $campCount = count($ctx['campaign_ids']);
            $linkCount = count($ctx['tracking_link_ids']);
            $runSalt = Str::upper(Str::random(3));
            $rows = [];

            // Deterministic canary lead for exact blind-index search & cross-tenant isolation
            $rows[] = [
                'organization_id' => $ctx['org_id'],
                'lead_reference' => $ctx['prefix'].'-CANARY-'.$runSalt.'-001',
                'campaign_id' => $ctx['campaign_ids'][0],
                'tracking_link_id' => $ctx['tracking_link_ids'][0],
                'type' => 'B2B',
                'status' => 'qualified',
                'priority' => 'urgent',
                'first_name' => $encrypter->encryptString(ucfirst($ctx['key']).' Canary'),
                'last_name' => $encrypter->encryptString('Lead'),
                'email' => $encrypter->encryptString($ctx['canary_email']),
                'email_hash' => $ctx['canary_email_hash'],
                'phone' => $encrypter->encryptString($ctx['canary_phone']),
                'phone_hash' => $ctx['canary_phone_hash'],
                'phone_tail_hash' => $ctx['canary_phone_tail_hash'],
                'company_name' => $encrypter->encryptString($ctx['canary_account']),
                'job_title' => 'VP Engineering',
                'employee_count' => 250,
                'location' => $pools['cities'][0],
                'requirement' => $pools['requirements'][0],
                'source' => 'tracking_link',
                'duplicate_count' => 0,
                'last_inquiry_at' => $now,
                'assigned_user_id' => $ctx['admin_id'],
                'converted_contact_id' => null,
                'converted_account_id' => null,
                'converted_deal_id' => null,
                'converted_at' => null,
                'custom_fields' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            for ($i = 1; $i < $perTenant; $i++) {
                $idItem = $pools['identities'][$i % count($pools['identities'])];
                $accItem = $pools['accounts'][$i % count($pools['accounts'])];
                $status = $statuses[$i % count($statuses)];
                $isConverted = $status === 'converted';

                $rows[] = [
                    'organization_id' => $ctx['org_id'],
                    'lead_reference' => sprintf('%s-%s-%07d', $ctx['prefix'], $runSalt, $i),
                    'campaign_id' => $ctx['campaign_ids'][$i % $campCount],
                    'tracking_link_id' => $ctx['tracking_link_ids'][$i % $linkCount],
                    'type' => ($i % 2 === 0) ? 'B2B' : 'B2C',
                    'status' => $status,
                    'priority' => $priorities[$i % count($priorities)],
                    'first_name' => $pools['first_names'][$i % count($pools['first_names'])],
                    'last_name' => $pools['last_names'][$i % count($pools['last_names'])],
                    'email' => $idItem['email'],
                    'email_hash' => $idItem['email_hash'],
                    'phone' => $idItem['phone'],
                    'phone_hash' => $idItem['phone_hash'],
                    'phone_tail_hash' => $idItem['phone_tail_hash'],
                    'company_name' => ($i % 2 === 0) ? $accItem['name'] : null,
                    'job_title' => 'Manager',
                    'employee_count' => ($i % 2 === 0) ? (($i % 300) + 10) : null,
                    'location' => $pools['cities'][$i % count($pools['cities'])],
                    'requirement' => $pools['requirements'][$i % count($pools['requirements'])],
                    'source' => $sources[$i % count($sources)],
                    'duplicate_count' => ($i % 10 === 0) ? 1 : 0,
                    'last_inquiry_at' => $now,
                    'assigned_user_id' => $ctx['user_ids'][$i % $userCount],
                    'converted_contact_id' => $isConverted ? ($conMin + ($i % $conSpan)) : null,
                    'converted_account_id' => $isConverted ? ($accMin + ($i % $accSpan)) : null,
                    'converted_deal_id' => $isConverted ? ($dealMin + ($i % $dealSpan)) : null,
                    'converted_at' => $isConverted ? $now : null,
                    'custom_fields' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) >= $this->chunkSize) {
                    DB::table('leads')->insert($rows);
                    $rows = [];
                }
            }

            if (! empty($rows)) {
                DB::table('leads')->insert($rows);
            }

            $endId = (int) DB::table('leads')->where('organization_id', $ctx['org_id'])->max('id');
            $ranges[$ctx['org_id']] = ['min' => $startId, 'max' => max($startId, $endId)];
        }

        return $ranges;
    }

    /**
     * @return array<int, array{min: int, max: int}>
     */
    private function seedLinkClicks(array $contexts, int $total): array
    {
        $this->log("Seeding {$total} link_clicks...");
        $devices = ['desktop', 'mobile', 'tablet'];
        $browsers = ['Chrome', 'Safari', 'Firefox', 'Edge'];
        $now = now()->format('Y-m-d H:i:s');
        $ranges = [];

        $perTenant = (int) ceil($total / count($contexts));
        foreach ($contexts as $ctx) {
            $startId = ((int) DB::table('link_clicks')->max('id')) + 1;
            $linkCount = count($ctx['tracking_link_ids']);
            $rows = [];

            for ($i = 0; $i < $perTenant; $i++) {
                $ipHash = hash('sha256', $ctx['org_id'].':ip:'.($i % 5000));
                $rows[] = [
                    'organization_id' => $ctx['org_id'],
                    'tracking_link_id' => $ctx['tracking_link_ids'][$i % $linkCount],
                    'click_token' => sprintf('%08x-%04x-4%03x-8%03x-%012x', $ctx['org_id'], ($i >> 16) & 0xFFFF, ($i >> 4) & 0xFFF, $i & 0xFFF, $i),
                    'ip_hash' => $ipHash,
                    'ip_address' => null,
                    'visitor_hash' => $ipHash,
                    'user_agent' => 'Mozilla/5.0 (ScaleBenchmark)',
                    'device' => $devices[$i % 3],
                    'browser' => $browsers[$i % 4],
                    'referer' => 'https://google.com',
                    'landing_page' => 'https://example.test/landing',
                    'clicked_at' => $now,
                ];

                if (count($rows) >= $this->chunkSize) {
                    DB::table('link_clicks')->insert($rows);
                    $rows = [];
                }
            }

            if (! empty($rows)) {
                DB::table('link_clicks')->insert($rows);
            }

            $endId = (int) DB::table('link_clicks')->where('organization_id', $ctx['org_id'])->max('id');
            $ranges[$ctx['org_id']] = ['min' => $startId, 'max' => max($startId, $endId)];
        }

        return $ranges;
    }

    private function seedTouchpoints(array $contexts, int $total, array $clickRanges, array $leadRanges, array $contactRanges, array $dealRanges): void
    {
        $this->log("Seeding {$total} touchpoints...");
        $milestones = ['link_clicked', 'lead_created', 'lead_qualified', 'deal_created', 'deal_won'];
        $now = now()->format('Y-m-d H:i:s');

        $perTenant = (int) ceil($total / count($contexts));
        foreach ($contexts as $ctx) {
            $clkMin = $clickRanges[$ctx['org_id']]['min'];
            $clkSpan = max(1, $clickRanges[$ctx['org_id']]['max'] - $clkMin + 1);
            $leadMin = $leadRanges[$ctx['org_id']]['min'];
            $leadSpan = max(1, $leadRanges[$ctx['org_id']]['max'] - $leadMin + 1);
            $conMin = $contactRanges[$ctx['org_id']]['min'];
            $conSpan = max(1, $contactRanges[$ctx['org_id']]['max'] - $conMin + 1);
            $dealMin = $dealRanges[$ctx['org_id']]['min'];
            $dealSpan = max(1, $dealRanges[$ctx['org_id']]['max'] - $dealMin + 1);
            $linkCount = count($ctx['tracking_link_ids']);
            $rows = [];

            for ($i = 0; $i < $perTenant; $i++) {
                $rows[] = [
                    'organization_id' => $ctx['org_id'],
                    'tracking_link_id' => $ctx['tracking_link_ids'][$i % $linkCount],
                    'link_click_id' => $clkMin + ($i % $clkSpan),
                    'lead_id' => $leadMin + ($i % $leadSpan),
                    'contact_id' => ($i % 3 === 0) ? ($conMin + ($i % $conSpan)) : null,
                    'deal_id' => ($i % 4 === 0) ? ($dealMin + ($i % $dealSpan)) : null,
                    'event_milestone' => $milestones[$i % count($milestones)],
                    'occurred_at' => $now,
                    'metadata' => null,
                    'created_at' => $now,
                ];

                if (count($rows) >= $this->chunkSize) {
                    DB::table('touchpoints')->insert($rows);
                    $rows = [];
                }
            }

            if (! empty($rows)) {
                DB::table('touchpoints')->insert($rows);
            }
        }
    }

    private function seedActivities(array $contexts, int $total, array $leadRanges, array $dealRanges): void
    {
        $this->log("Seeding {$total} activities...");
        $actions = ['call', 'email', 'note', 'meeting', 'whatsapp_message', 'stage_changed'];
        $now = now()->format('Y-m-d H:i:s');

        $perTenant = (int) ceil($total / count($contexts));
        foreach ($contexts as $ctx) {
            $leadMin = $leadRanges[$ctx['org_id']]['min'];
            $leadSpan = max(1, $leadRanges[$ctx['org_id']]['max'] - $leadMin + 1);
            $dealMin = $dealRanges[$ctx['org_id']]['min'];
            $dealSpan = max(1, $dealRanges[$ctx['org_id']]['max'] - $dealMin + 1);
            $userCount = count($ctx['user_ids']);
            $rows = [];

            for ($i = 0; $i < $perTenant; $i++) {
                $isLead = ($i % 2 === 0);
                $rows[] = [
                    'organization_id' => $ctx['org_id'],
                    'user_id' => $ctx['user_ids'][$i % $userCount],
                    'activitable_type' => $isLead
                        ? \App\Modules\Leads\Models\Lead::class
                        : \App\Modules\Pipeline\Models\Deal::class,
                    'activitable_id' => $isLead
                        ? ($leadMin + ($i % $leadSpan))
                        : ($dealMin + ($i % $dealSpan)),
                    'action' => $actions[$i % count($actions)],
                    'description' => 'Automated scale verification activity log entry.',
                    'metadata' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) >= $this->chunkSize) {
                    DB::table('activities')->insert($rows);
                    $rows = [];
                }
            }

            if (! empty($rows)) {
                DB::table('activities')->insert($rows);
            }
        }
    }

    private function seedFollowUps(array $contexts, int $total, array $leadRanges): void
    {
        $this->log("Seeding {$total} follow_ups...");
        $types = ['call', 'whatsapp', 'email', 'meeting'];
        $statuses = ['pending', 'completed', 'missed', 'rescheduled'];
        $now = now()->format('Y-m-d H:i:s');
        $dueAt = now()->addDays(2)->format('Y-m-d H:i:s');

        $perTenant = (int) ceil($total / count($contexts));
        foreach ($contexts as $ctx) {
            $leadMin = $leadRanges[$ctx['org_id']]['min'];
            $leadSpan = max(1, $leadRanges[$ctx['org_id']]['max'] - $leadMin + 1);
            $userCount = count($ctx['user_ids']);
            $rows = [];

            for ($i = 0; $i < $perTenant; $i++) {
                $status = $statuses[$i % count($statuses)];
                $rows[] = [
                    'organization_id' => $ctx['org_id'],
                    'lead_id' => $leadMin + ($i % $leadSpan),
                    'assigned_user_id' => $ctx['user_ids'][$i % $userCount],
                    'created_by_user_id' => $ctx['admin_id'],
                    'type' => $types[$i % count($types)],
                    'due_at' => $dueAt,
                    'completed_at' => $status === 'completed' ? $now : null,
                    'next_follow_up_at' => null,
                    'status' => $status,
                    'notes' => 'Scheduled follow-up for scale verification.',
                    'outcome' => $status === 'completed' ? 'Connected with decision maker' : null,
                    'alert_count' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) >= $this->chunkSize) {
                    DB::table('follow_ups')->insert($rows);
                    $rows = [];
                }
            }

            if (! empty($rows)) {
                DB::table('follow_ups')->insert($rows);
            }
        }
    }

    private function seedAuditLogs(array $contexts, int $total, array $leadRanges): void
    {
        $this->log("Seeding {$total} audit_logs...");
        $actions = ['lead.created', 'lead.updated', 'deal.stage_changed', 'contact.viewed', 'export.requested'];
        $now = now()->format('Y-m-d H:i:s');

        $perTenant = (int) ceil($total / count($contexts));
        foreach ($contexts as $ctx) {
            $leadMin = $leadRanges[$ctx['org_id']]['min'];
            $leadSpan = max(1, $leadRanges[$ctx['org_id']]['max'] - $leadMin + 1);
            $userCount = count($ctx['user_ids']);
            $rows = [];

            for ($i = 0; $i < $perTenant; $i++) {
                $rows[] = [
                    'organization_id' => $ctx['org_id'],
                    'user_id' => $ctx['user_ids'][$i % $userCount],
                    'action' => $actions[$i % count($actions)],
                    'auditable_type' => \App\Modules\Leads\Models\Lead::class,
                    'auditable_id' => $leadMin + ($i % $leadSpan),
                    'old_values' => null,
                    'new_values' => null,
                    'ip_address' => null,
                    'user_agent' => null,
                    'created_at' => $now,
                ];

                if (count($rows) >= $this->chunkSize) {
                    DB::table('audit_logs')->insert($rows);
                    $rows = [];
                }
            }

            if (! empty($rows)) {
                DB::table('audit_logs')->insert($rows);
            }
        }
    }

    private function seedUserAccessLogs(array $contexts, int $total): void
    {
        $this->log("Seeding {$total} user_access_logs...");
        $cities = [
            ['country' => 'India', 'code' => 'IN', 'region' => 'Karnataka', 'city' => 'Bengaluru', 'lat' => 12.971599, 'lon' => 77.594566],
            ['country' => 'India', 'code' => 'IN', 'region' => 'Maharashtra', 'city' => 'Mumbai', 'lat' => 19.075984, 'lon' => 72.877656],
            ['country' => 'United States', 'code' => 'US', 'region' => 'California', 'city' => 'San Francisco', 'lat' => 37.774929, 'lon' => -122.419416],
            ['country' => 'United Kingdom', 'code' => 'GB', 'region' => 'England', 'city' => 'London', 'lat' => 51.507351, 'lon' => -0.127758],
            ['country' => 'Singapore', 'code' => 'SG', 'region' => 'Central', 'city' => 'Singapore', 'lat' => 1.352083, 'lon' => 103.819836],
        ];
        $devices = ['Desktop', 'Mobile', 'Tablet'];
        $now = now()->format('Y-m-d H:i:s');

        $perTenant = (int) ceil($total / count($contexts));
        foreach ($contexts as $ctx) {
            $userCount = count($ctx['user_ids']);
            $rows = [];

            for ($i = 0; $i < $perTenant; $i++) {
                $loc = $cities[$i % count($cities)];
                $rows[] = [
                    'user_id' => $ctx['user_ids'][$i % $userCount],
                    'organization_id' => $ctx['org_id'],
                    'user_name' => ucfirst($ctx['key']).' User',
                    'user_email' => 'user@'.$ctx['key'].'.local',
                    'user_role' => 'sales_rep',
                    'event_type' => ($i % 5 === 0) ? 'api_access' : 'login',
                    'auth_method' => 'web_session',
                    'status' => ($i % 20 === 0) ? 'failed' : 'success',
                    'request_path' => '/dashboard',
                    'ip_address' => '203.0.113.'.(($i % 250) + 1),
                    'country' => $loc['country'],
                    'country_code' => $loc['code'],
                    'region' => $loc['region'],
                    'city' => $loc['city'],
                    'latitude' => $loc['lat'],
                    'longitude' => $loc['lon'],
                    'timezone' => 'Asia/Kolkata',
                    'device_type' => $devices[$i % 3],
                    'os' => 'macOS',
                    'browser' => 'Chrome',
                    'user_agent' => 'Mozilla/5.0',
                    'identifier_type' => 'email',
                    'identifier_value' => 'user@'.$ctx['key'].'.local',
                    'session_id' => null,
                    'device_fingerprint' => null,
                    'ip_hash' => hash('sha256', '203.0.113.'.(($i % 250) + 1)),
                    'metadata' => null,
                    'accessed_at' => $now,
                ];

                if (count($rows) >= $this->chunkSize) {
                    DB::table('user_access_logs')->insert($rows);
                    $rows = [];
                }
            }

            if (! empty($rows)) {
                DB::table('user_access_logs')->insert($rows);
            }
        }
    }

    /**
     * @return array<int, array{min: int, max: int}>
     */
    private function existingRanges(string $table, array $contexts): array
    {
        $ranges = [];
        foreach ($contexts as $ctx) {
            $row = DB::table($table)
                ->where('organization_id', $ctx['org_id'])
                ->selectRaw('MIN(id) as min_id, MAX(id) as max_id')
                ->first();
            $min = (int) ($row->min_id ?? 1);
            $max = (int) ($row->max_id ?? $min);
            $ranges[$ctx['org_id']] = ['min' => $min, 'max' => max($min, $max)];
        }

        return $ranges;
    }

    private function log(string $message): void
    {
        if ($this->progressCallback !== null) {
            ($this->progressCallback)($message);

            return;
        }

        if ($this->command !== null) {
            $this->command->info($message);
        }
    }
}
