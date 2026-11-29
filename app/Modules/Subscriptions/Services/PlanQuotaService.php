<?php

namespace App\Modules\Subscriptions\Services;

use App\Models\Organization;
use App\Modules\Subscriptions\Models\OrganizationQuotaAlert;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Subscriptions\Notifications\QuotaAlertNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PlanQuotaService
{
    public function resolveActiveSubscription(Organization|int|null $organization): ?Subscription
    {
        $orgId = $this->resolveOrgId($organization);
        if ($orgId === null || ! Schema::hasTable('subscriptions')) {
            return null;
        }

        return Subscription::query()
            ->with('plan')
            ->where('organization_id', $orgId)
            ->whereIn('status', ['active', 'authenticated'])
            ->latest('id')
            ->first();
    }

    public function resolvePlan(Organization|int|null $organization): ?SubscriptionPlan
    {
        return $this->resolveActiveSubscription($organization)?->plan;
    }

    /**
     * @return array<string, mixed>
     */
    public function usageSummary(Organization|int $organization): array
    {
        $org = $organization instanceof Organization
            ? $organization
            : Organization::query()->find($organization);

        $orgId = $org?->id;
        $subscription = $org ? $this->resolveActiveSubscription($org) : null;
        $plan = $subscription?->plan;

        $leadsUsed = $orgId && Schema::hasTable('leads')
            ? DB::table('leads')
                ->where('organization_id', $orgId)
                ->where('created_at', '>=', now()->startOfMonth())
                ->count()
            : 0;

        $usersUsed = $orgId && Schema::hasTable('organization_user')
            ? DB::table('organization_user')->where('organization_id', $orgId)->count()
            : 0;

        $pendingInvitations = $orgId && Schema::hasTable('organization_invitations')
            ? DB::table('organization_invitations')
                ->where('organization_id', $orgId)
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->count()
            : 0;

        $campaignsUsed = $orgId && Schema::hasTable('campaigns')
            ? DB::table('campaigns')->where('organization_id', $orgId)->whereNull('deleted_at')->count()
            : 0;

        $trackingLinksUsed = $orgId && Schema::hasTable('tracking_links')
            ? DB::table('tracking_links')->where('organization_id', $orgId)->count()
            : 0;

        $baseLeadLimit = $plan ? (int) $plan->lead_limit : null;
        $bonusCredits = $org ? (int) ($org->bonus_lead_credits ?? 0) : 0;
        $effectiveLeadLimit = $baseLeadLimit !== null ? $baseLeadLimit + $bonusCredits : null;
        $leadPercent = ($effectiveLeadLimit !== null && $effectiveLeadLimit > 0)
            ? min(100, (int) round(($leadsUsed / $effectiveLeadLimit) * 100))
            : 0;

        $userLimit = $plan ? (int) $plan->user_limit : null;
        $campaignLimit = $plan?->campaign_limit !== null ? (int) $plan->campaign_limit : null;
        $trackingLinkLimit = $plan?->tracking_link_limit !== null ? (int) $plan->tracking_link_limit : null;

        $isFreemium = $plan !== null && $plan->isFree();
        $strictUserCap = $plan !== null && ($plan->isFree() || (int) $plan->extra_user_price_paise === 0);

        return [
            'has_plan' => $plan !== null,
            'is_freemium' => $isFreemium,
            'plan_code' => $plan?->code,
            'plan_name' => $plan?->name,
            'leads_used' => $leadsUsed,
            'base_lead_limit' => $baseLeadLimit,
            'bonus_lead_credits' => $bonusCredits,
            'effective_lead_limit' => $effectiveLeadLimit,
            'leads_remaining' => $effectiveLeadLimit !== null ? max(0, $effectiveLeadLimit - $leadsUsed) : null,
            'lead_usage_percent' => $leadPercent,
            'lead_quota_reached' => $effectiveLeadLimit !== null && $leadsUsed >= $effectiveLeadLimit,
            'users_used' => $usersUsed,
            'pending_invitations' => $pendingInvitations,
            'user_limit' => $userLimit,
            'seat_quota_reached' => $strictUserCap && $userLimit !== null && ($usersUsed + $pendingInvitations) >= $userLimit,
            'campaigns_used' => $campaignsUsed,
            'campaign_limit' => $campaignLimit,
            'campaign_quota_reached' => $campaignLimit !== null && $campaignsUsed >= $campaignLimit,
            'tracking_links_used' => $trackingLinksUsed,
            'tracking_link_limit' => $trackingLinkLimit,
            'tracking_link_quota_reached' => $trackingLinkLimit !== null && $trackingLinksUsed >= $trackingLinkLimit,
            'allow_csv_export' => $plan === null ? true : (bool) $plan->allow_csv_export,
        ];
    }

    public function canCreateLead(Organization|int $organization): bool
    {
        $summary = $this->usageSummary($organization);
        if (! $summary['has_plan']) {
            return true;
        }

        if ($summary['lead_quota_reached']) {
            $this->dispatchQuotaAlertsIfNeeded($organization);

            return false;
        }

        return true;
    }

    public function canAddTeamMember(Organization|int $organization): bool
    {
        $summary = $this->usageSummary($organization);

        return ! $summary['seat_quota_reached'];
    }

    public function canCreateCampaign(Organization|int $organization): bool
    {
        $summary = $this->usageSummary($organization);

        return ! $summary['campaign_quota_reached'];
    }

    public function canCreateTrackingLink(Organization|int $organization): bool
    {
        $summary = $this->usageSummary($organization);

        return ! $summary['tracking_link_quota_reached'];
    }

    /**
     * @param  array<string, mixed>|null  $usage
     */
    public function trackingLinkLimitMessage(Organization|int $organization, ?array $usage = null): string
    {
        $summary = $usage ?? $this->usageSummary($organization);
        $used = (int) ($summary['tracking_links_used'] ?? 0);
        $limit = (int) ($summary['tracking_link_limit'] ?? 0);
        $planName = $summary['plan_name'] ?? 'Freemium Plan';

        if (! empty($summary['is_freemium'])) {
            return sprintf(
                'Tracking link limit reached (%d/%d on %s). Upgrade to Starter or Gold for unlimited tracking links.',
                $used,
                $limit,
                $planName,
            );
        }

        return sprintf(
            'Tracking link limit reached (%d/%d on %s). Upgrade your plan to create more tracking links.',
            $used,
            $limit,
            $planName,
        );
    }

    public function canExportCsv(Organization|int $organization): bool
    {
        $summary = $this->usageSummary($organization);

        return (bool) $summary['allow_csv_export'];
    }

    public function dispatchQuotaAlertsIfNeeded(Organization|int $organization): void
    {
        $org = $organization instanceof Organization
            ? $organization
            : Organization::query()->find($organization);

        if (! $org instanceof Organization || ! Schema::hasTable('organization_quota_alerts')) {
            return;
        }

        $plan = $this->resolvePlan($org);
        if (! $plan instanceof SubscriptionPlan) {
            return;
        }

        $summary = $this->usageSummary($org);
        $limit = (int) ($summary['effective_lead_limit'] ?? 0);
        $used = (int) ($summary['leads_used'] ?? 0);
        if ($limit <= 0) {
            return;
        }

        $percent = ($used / $limit) * 100;
        $thresholds = [];
        if ($percent >= 80) {
            $thresholds[] = 80;
        }
        if ($percent >= 100) {
            $thresholds[] = 100;
        }

        if ($thresholds === []) {
            return;
        }

        $periodKey = now()->format('Y-m');
        $admins = $org->users()->wherePivot('role', 'org_admin')->get();

        foreach ($thresholds as $threshold) {
            $alreadySent = OrganizationQuotaAlert::query()
                ->where('organization_id', $org->id)
                ->where('period_key', $periodKey)
                ->where('threshold_percent', $threshold)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            try {
                OrganizationQuotaAlert::query()->create([
                    'organization_id' => $org->id,
                    'period_key' => $periodKey,
                    'threshold_percent' => $threshold,
                    'leads_count' => $used,
                    'lead_limit' => $limit,
                    'sent_at' => now(),
                ]);

                foreach ($admins as $admin) {
                    $admin->notify(new QuotaAlertNotification($org, $plan, $threshold, $used, $limit));
                }
            } catch (Throwable) {
                // Ignore race-condition unique constraint collisions on concurrent lead ingestion.
            }
        }
    }

    private function resolveOrgId(Organization|int|null $organization): ?int
    {
        if ($organization instanceof Organization) {
            return (int) $organization->id;
        }

        return is_int($organization) && $organization > 0 ? $organization : null;
    }
}
