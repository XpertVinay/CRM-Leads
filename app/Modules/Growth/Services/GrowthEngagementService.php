<?php

namespace App\Modules\Growth\Services;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Compliance\Services\AuditService;
use App\Modules\CustomFields\Models\CustomFieldDefinition;
use App\Modules\Growth\Models\OrganizationReferral;
use App\Modules\Growth\Models\ProductFeedback;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Notifications\SubscriptionNotification;
use App\Modules\Subscriptions\Services\PlanQuotaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GrowthEngagementService
{
    public function __construct(
        private readonly PlanQuotaService $quotaService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Record referral attribution when a new organization registers with a referral code.
     */
    public function recordReferralRegistration(
        Organization $referredOrg,
        string $rawReferralCode,
        User $actor,
    ): ?OrganizationReferral {
        $code = Str::upper(trim($rawReferralCode));
        if ($code === '' || ! Schema::hasTable('organization_referrals')) {
            return null;
        }

        $referrerOrg = Organization::query()
            ->where('referral_code', $code)
            ->where('status', 'active')
            ->where('id', '!=', $referredOrg->id)
            ->first();

        if (! $referrerOrg instanceof Organization) {
            return null;
        }

        $signupBonus = (int) config('relxcrm.growth_strategy.referral_signup_bonus_leads', 5);

        return DB::transaction(function () use ($referrerOrg, $referredOrg, $actor, $code, $signupBonus): OrganizationReferral {
            $referredOrg->forceFill([
                'referred_by_organization_id' => $referrerOrg->id,
            ])->save();

            $referral = OrganizationReferral::query()->firstOrCreate(
                ['referred_organization_id' => $referredOrg->id],
                [
                    'referrer_organization_id' => $referrerOrg->id,
                    'referrer_user_id' => $actor->id,
                    'referral_code_used' => $code,
                    'status' => OrganizationReferral::STATUS_REGISTERED,
                    'bonus_leads_awarded' => $signupBonus,
                ],
            );

            if ($referral->wasRecentlyCreated && $signupBonus > 0) {
                $referrerOrg->increment('bonus_lead_credits', $signupBonus);
                $referredOrg->increment('bonus_lead_credits', $signupBonus);

                $this->auditService->record(
                    action: 'growth.referral_registered',
                    auditable: $referral,
                    newValues: [
                        'referrer_organization_id' => $referrerOrg->id,
                        'referred_organization_id' => $referredOrg->id,
                        'bonus_leads_awarded' => $signupBonus,
                    ],
                    organizationId: $referredOrg->id,
                    userId: $actor->id,
                );
            }

            return $referral;
        });
    }

    /**
     * Reward the referrer organization once the referred organization activates a paid subscription.
     */
    public function rewardPaidReferralIfEligible(Subscription $subscription): void
    {
        if (! Schema::hasTable('organization_referrals')) {
            return;
        }

        $subscription->loadMissing(['plan', 'organization']);
        if (! $subscription->isOperational() || ($subscription->plan && $subscription->plan->isFree())) {
            return;
        }

        $referral = OrganizationReferral::query()
            ->where('referred_organization_id', $subscription->organization_id)
            ->where('status', OrganizationReferral::STATUS_REGISTERED)
            ->first();

        if (! $referral instanceof OrganizationReferral) {
            return;
        }

        $paidBonusLeads = (int) config('relxcrm.growth_strategy.referral_paid_bonus_leads', 10);
        $paidCreditPaise = (int) config('relxcrm.growth_strategy.referral_paid_credit_paise', 50000);

        DB::transaction(function () use ($referral, $subscription, $paidBonusLeads, $paidCreditPaise): void {
            $locked = OrganizationReferral::query()->whereKey($referral->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== OrganizationReferral::STATUS_REGISTERED) {
                return;
            }

            $locked->update([
                'status' => OrganizationReferral::STATUS_REWARDED,
                'bonus_leads_awarded' => (int) $locked->bonus_leads_awarded + $paidBonusLeads,
                'credit_paise_awarded' => $paidCreditPaise,
                'qualified_at' => now(),
                'rewarded_at' => now(),
            ]);

            $referrer = Organization::query()->find($locked->referrer_organization_id);
            if ($referrer instanceof Organization) {
                if ($paidBonusLeads > 0) {
                    $referrer->increment('bonus_lead_credits', $paidBonusLeads);
                }

                $referrerAdmins = $referrer->users()->wherePivot('role', 'org_admin')->get();
                foreach ($referrerAdmins as $admin) {
                    $admin->notify(new SubscriptionNotification(
                        $subscription,
                        'referral_reward_unlocked',
                        'B2B Referral Reward Unlocked!',
                        sprintf(
                            '%s activated a paid %s! Your organization earned +%d bonus lead credits and ₹%s renewal reward credit.',
                            $subscription->organization?->name ?? 'Your referred business',
                            $subscription->plan?->name ?? 'plan',
                            $paidBonusLeads,
                            number_format((int) round($paidCreditPaise / 100)),
                        ),
                    ));
                }
            }
        });
    }

    /**
     * Save business profile enrichment metadata and optionally seed vertical custom fields.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{organization: Organization, fields_created: int, bonus_awarded: int}
     */
    public function enrichOrganizationProfile(Organization $organization, array $attributes, User $actor): array
    {
        $wasAlreadyEnriched = $organization->enrichment_completed_at !== null;
        $bonusLeadCredits = $wasAlreadyEnriched
            ? 0
            : (int) config('relxcrm.growth_strategy.enrichment_bonus_leads', 3);

        $vertical = (string) $attributes['industry_vertical'];
        $channels = array_values(array_filter(array_map(
            static fn (mixed $c): string => trim((string) $c),
            is_array($attributes['primary_channels'] ?? null) ? $attributes['primary_channels'] : [],
        )));

        $fieldsCreated = 0;

        DB::transaction(function () use (
            $organization,
            $attributes,
            $vertical,
            $channels,
            $bonusLeadCredits,
            $actor,
            &$fieldsCreated,
        ): void {
            $settings = is_array($organization->settings) ? $organization->settings : [];
            $settings['industry'] = config("relxcrm.industries.{$vertical}.label", $vertical);

            $organization->fill([
                'industry_vertical' => $vertical,
                'team_size_band' => $attributes['team_size_band'],
                'monthly_lead_goal' => $attributes['monthly_lead_goal'] ?? null,
                'primary_channels' => $channels,
                'enrichment_completed_at' => $organization->enrichment_completed_at ?? now(),
                'settings' => $settings,
            ]);
            $organization->save();

            if ($bonusLeadCredits > 0) {
                $organization->increment('bonus_lead_credits', $bonusLeadCredits);
            }

            if (! empty($attributes['apply_industry_template'])) {
                $fieldsCreated = $this->seedIndustryTemplateFields($organization, $vertical);
            }

            $this->auditService->record(
                action: 'growth.organization_enriched',
                auditable: $organization,
                newValues: [
                    'industry_vertical' => $vertical,
                    'team_size_band' => $attributes['team_size_band'],
                    'primary_channels' => $channels,
                    'fields_created' => $fieldsCreated,
                    'bonus_awarded' => $bonusLeadCredits,
                ],
                organizationId: $organization->id,
                userId: $actor->id,
            );
        });

        return [
            'organization' => $organization->fresh(),
            'fields_created' => $fieldsCreated,
            'bonus_awarded' => $bonusLeadCredits,
        ];
    }

    /**
     * Seed tailored lead custom fields for the chosen industry vertical.
     */
    public function seedIndustryTemplateFields(Organization $organization, string $vertical): int
    {
        if (! Schema::hasTable('custom_field_definitions')) {
            return 0;
        }

        $templates = $this->industryFieldTemplates($vertical);
        $created = 0;

        foreach ($templates as $index => $tpl) {
            $exists = CustomFieldDefinition::query()
                ->where('organization_id', $organization->id)
                ->where('entity_type', 'lead')
                ->where('field_key', $tpl['field_key'])
                ->exists();

            if ($exists) {
                continue;
            }

            CustomFieldDefinition::query()->create([
                'organization_id' => $organization->id,
                'entity_type' => 'lead',
                'field_key' => $tpl['field_key'],
                'label' => $tpl['label'],
                'data_type' => $tpl['data_type'],
                'options' => $tpl['options'] ?? null,
                'is_required' => false,
                'order_index' => $index + 1,
            ]);
            $created++;
        }

        return $created;
    }

    public function storeFeedback(Organization $organization, User $actor, array $payload): ProductFeedback
    {
        $feedback = ProductFeedback::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $actor->id,
            'category' => $payload['category'],
            'requested_channel' => $payload['requested_channel'] ?? null,
            'rating' => $payload['rating'] ?? null,
            'message' => trim((string) $payload['message']),
            'status' => 'new',
        ]);

        $this->auditService->record(
            action: 'growth.feedback_submitted',
            auditable: $feedback,
            newValues: [
                'category' => $feedback->category,
                'requested_channel' => $feedback->requested_channel,
                'rating' => $feedback->rating,
            ],
            organizationId: $organization->id,
            userId: $actor->id,
        );

        return $feedback;
    }

    /**
     * Build dashboard engagement checklist, referral summary, and quota overview for an organization.
     *
     * @return array<string, mixed>
     */
    public function dashboardSnapshot(Organization $organization): array
    {
        $referralCode = $organization->ensureReferralCode();
        $usage = $this->quotaService->usageSummary($organization);

        $leadsCount = Schema::hasTable('leads')
            ? DB::table('leads')->where('organization_id', $organization->id)->count()
            : 0;
        $linksCount = (int) ($usage['tracking_links_used'] ?? 0);
        $followUpsCount = Schema::hasTable('follow_ups')
            ? DB::table('follow_ups')->where('organization_id', $organization->id)->count()
            : 0;
        $dealsCount = Schema::hasTable('deals')
            ? DB::table('deals')->where('organization_id', $organization->id)->count()
            : 0;
        $customFieldsCount = Schema::hasTable('custom_field_definitions')
            ? DB::table('custom_field_definitions')->where('organization_id', $organization->id)->count()
            : 0;

        $referrals = Schema::hasTable('organization_referrals')
            ? OrganizationReferral::query()
                ->where('referrer_organization_id', $organization->id)
                ->get()
            : collect();

        $steps = [
            [
                'key' => 'enrich_profile',
                'title' => 'Enrich business profile & vertical (+3 bonus leads)',
                'completed' => $organization->enrichment_completed_at !== null,
                'action_type' => 'modal',
                'action_label' => 'Enrich Now',
            ],
            [
                'key' => 'create_tracking_link',
                'title' => 'Create your first ad or WhatsApp tracking link',
                'completed' => $linksCount > 0,
                'action_url' => route('tracking-links.index'),
                'action_label' => 'Create Link',
            ],
            [
                'key' => 'capture_first_lead',
                'title' => 'Capture or add your first qualified lead',
                'completed' => $leadsCount > 0,
                'action_url' => route('leads.index'),
                'action_label' => 'Add Lead',
            ],
            [
                'key' => 'schedule_followup',
                'title' => 'Log a follow-up or move a deal in pipeline',
                'completed' => $followUpsCount > 0 || $dealsCount > 0,
                'action_url' => route('follow-ups.index'),
                'action_label' => 'Open Follow-ups',
            ],
            [
                'key' => 'customize_fields',
                'title' => 'Tailor custom fields or invite a partner org',
                'completed' => $customFieldsCount > 0 || $referrals->isNotEmpty(),
                'action_url' => route('settings.custom-fields'),
                'action_label' => 'Custom Fields',
            ],
        ];

        $completedCount = collect($steps)->where('completed', true)->count();

        return [
            'usage' => $usage,
            'referral' => [
                'code' => $referralCode,
                'url' => route('register', ['ref' => $referralCode, 'plan' => 'freemium']),
                'referred_count' => $referrals->count(),
                'paid_referrals_count' => $referrals->where('status', OrganizationReferral::STATUS_REWARDED)->count(),
                'bonus_leads_earned' => (int) $referrals->sum('bonus_leads_awarded'),
                'credit_rupees_earned' => (int) round($referrals->sum('credit_paise_awarded') / 100),
            ],
            'enrichment' => [
                'completed' => $organization->enrichment_completed_at !== null,
                'industry_vertical' => $organization->industry_vertical,
                'team_size_band' => $organization->team_size_band,
                'monthly_lead_goal' => $organization->monthly_lead_goal,
                'primary_channels' => $organization->primary_channels ?? [],
            ],
            'checklist' => [
                'steps' => $steps,
                'completed_count' => $completedCount,
                'total_count' => count($steps),
                'percent' => (int) round(($completedCount / max(1, count($steps))) * 100),
            ],
        ];
    }

    /**
     * @return array<int, array{field_key: string, label: string, data_type: string, options?: array<int, string>}>
     */
    private function industryFieldTemplates(string $vertical): array
    {
        return match ($vertical) {
            'realestate' => [
                ['field_key' => 'project_locality', 'label' => 'Project / Locality', 'data_type' => 'text'],
                ['field_key' => 'budget_band', 'label' => 'Budget Band', 'data_type' => 'select', 'options' => ['Under ₹50L', '₹50L – ₹1Cr', '₹1Cr – ₹2.5Cr', '₹2.5Cr+']],
                ['field_key' => 'property_type', 'label' => 'Property Type', 'data_type' => 'select', 'options' => ['2BHK', '3BHK', 'Plot', 'Commercial']],
                ['field_key' => 'site_visit_date', 'label' => 'Preferred Site Visit Date', 'data_type' => 'date'],
            ],
            'healthcare' => [
                ['field_key' => 'treatment_specialty', 'label' => 'Treatment / Specialty', 'data_type' => 'select', 'options' => ['Dental', 'Dermatology / Skin', 'Orthopedics', 'General Consultation']],
                ['field_key' => 'clinic_branch', 'label' => 'Preferred Branch', 'data_type' => 'text'],
                ['field_key' => 'preferred_slot_date', 'label' => 'Preferred Slot Date', 'data_type' => 'date'],
            ],
            'finance' => [
                ['field_key' => 'loan_policy_type', 'label' => 'Loan / Policy Type', 'data_type' => 'select', 'options' => ['Home Loan', 'Business Loan', 'LAP', 'Term / Health Insurance']],
                ['field_key' => 'ticket_size_inr', 'label' => 'Ticket Size (INR)', 'data_type' => 'number'],
                ['field_key' => 'kyc_docs_ready', 'label' => 'KYC / Docs Ready', 'data_type' => 'boolean'],
            ],
            'education' => [
                ['field_key' => 'course_batch', 'label' => 'Course / Batch', 'data_type' => 'text'],
                ['field_key' => 'study_mode', 'label' => 'Mode', 'data_type' => 'select', 'options' => ['Online Live', 'Offline Classroom', 'Hybrid']],
                ['field_key' => 'fee_plan', 'label' => 'Preferred Fee Plan', 'data_type' => 'select', 'options' => ['One-time', 'EMI / Installment']],
            ],
            'ecommerce' => [
                ['field_key' => 'order_moq', 'label' => 'Order Quantity / MOQ', 'data_type' => 'number'],
                ['field_key' => 'buyer_type', 'label' => 'Buyer Type', 'data_type' => 'select', 'options' => ['Wholesale / Distributor', 'Retail / D2C']],
                ['field_key' => 'delivery_pincode', 'label' => 'Delivery Pincode', 'data_type' => 'text'],
            ],
            default => [
                ['field_key' => 'service_scope', 'label' => 'Service Scope', 'data_type' => 'select', 'options' => ['Website / App', 'CRM / Automation', 'Digital Marketing', 'Retainer Support']],
                ['field_key' => 'monthly_retainer_inr', 'label' => 'Estimated Monthly Budget (INR)', 'data_type' => 'number'],
                ['field_key' => 'buyer_gstin', 'label' => 'Buyer GSTIN', 'data_type' => 'text'],
            ],
        };
    }
}
