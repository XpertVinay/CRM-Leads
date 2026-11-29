<?php

namespace App\Modules\Tracking\Services;

use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Models\Touchpoint;
use App\Modules\Tracking\Models\TrackingLink;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class AttributionCalculationService
{
    public const MODELS = ['first_touch', 'last_touch', 'linear'];

    public function isWonDeal(Deal $deal): bool
    {
        $deal->loadMissing('pipelineStage');

        return $deal->pipelineStage?->category === 'won';
    }

    /**
     * Resolve chronological deduplicated touchpoints for a deal.
     *
     * @return Collection<int, Touchpoint>
     */
    public function resolveDealTouchpoints(Deal $deal): Collection
    {
        $convertedLeadId = Lead::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $deal->organization_id)
            ->where('converted_deal_id', $deal->id)
            ->value('id');

        $touchpoints = Touchpoint::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $deal->organization_id)
            ->whereNotNull('tracking_link_id')
            ->where(function ($query) use ($deal, $convertedLeadId): void {
                $query->where('deal_id', $deal->id);

                if ($convertedLeadId !== null) {
                    $query->orWhere('lead_id', (int) $convertedLeadId);
                }

                if ($deal->contact_id !== null) {
                    $query->orWhere(function ($contactQuery) use ($deal): void {
                        $contactQuery->where('contact_id', $deal->contact_id)
                            ->whereNull('deal_id');
                    });
                }
            })
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        if ($touchpoints->isEmpty()) {
            return collect();
        }

        $hasPreDealTouchpoints = $touchpoints->contains(
            static fn (Touchpoint $tp): bool => $tp->event_milestone !== 'deal_won',
        );

        if ($hasPreDealTouchpoints) {
            $touchpoints = $touchpoints
                ->reject(static fn (Touchpoint $tp): bool => $tp->event_milestone === 'deal_won')
                ->values();
        }

        $seenClickIds = [];

        return $touchpoints
            ->filter(function (Touchpoint $tp) use (&$seenClickIds): bool {
                if ($tp->link_click_id === null) {
                    return true;
                }

                $clickId = (int) $tp->link_click_id;
                if (isset($seenClickIds[$clickId])) {
                    return false;
                }

                $seenClickIds[$clickId] = true;

                return true;
            })
            ->values();
    }

    /**
     * Attribute revenue for a single Won deal using exact-sum cent distribution.
     *
     * @return array<int, array{tracking_link_id: int, touchpoint_id: int, cents: int, amount: float}>
     */
    public function attributeDeal(Deal $deal, string $model = 'first_touch'): array
    {
        if (! in_array($model, self::MODELS, true)) {
            throw new InvalidArgumentException("Unsupported attribution model [{$model}].");
        }

        if (! $this->isWonDeal($deal)) {
            return [];
        }

        $totalCents = (int) round(((float) $deal->amount) * 100);
        if ($totalCents <= 0) {
            return [];
        }

        $touchpoints = $this->resolveDealTouchpoints($deal);
        if ($touchpoints->isEmpty()) {
            return [];
        }

        if ($model === 'first_touch') {
            /** @var Touchpoint $first */
            $first = $touchpoints->first();

            return [[
                'tracking_link_id' => (int) $first->tracking_link_id,
                'touchpoint_id' => (int) $first->id,
                'cents' => $totalCents,
                'amount' => round($totalCents / 100, 2),
            ]];
        }

        if ($model === 'last_touch') {
            /** @var Touchpoint $last */
            $last = $touchpoints->last();

            return [[
                'tracking_link_id' => (int) $last->tracking_link_id,
                'touchpoint_id' => (int) $last->id,
                'cents' => $totalCents,
                'amount' => round($totalCents / 100, 2),
            ]];
        }

        $count = $touchpoints->count();
        $baseCents = intdiv($totalCents, $count);
        $remainder = $totalCents % $count;

        $allocations = [];
        foreach ($touchpoints->values() as $index => $tp) {
            $cents = $baseCents + ($index < $remainder ? 1 : 0);
            $allocations[] = [
                'tracking_link_id' => (int) $tp->tracking_link_id,
                'touchpoint_id' => (int) $tp->id,
                'cents' => $cents,
                'amount' => round($cents / 100, 2),
            ];
        }

        return $allocations;
    }

    /**
     * Batch-attribute revenue across a collection of deals using O(1) SQL queries.
     *
     * @param  Collection<int, Deal>  $deals
     * @return array<int, array<int, array{tracking_link_id: int, touchpoint_id: int, cents: int, amount: float}>>
     */
    public function attributeDealsBatch(Collection $deals, string $model = 'first_touch'): array
    {
        if (! in_array($model, self::MODELS, true)) {
            throw new InvalidArgumentException("Unsupported attribution model [{$model}].");
        }

        if ($deals->isEmpty()) {
            return [];
        }

        (new \Illuminate\Database\Eloquent\Collection($deals->all()))->loadMissing('pipelineStage');

        $eligibleDeals = $deals->filter(function (Deal $deal): bool {
            return $deal->pipelineStage?->category === 'won'
                && (int) round(((float) $deal->amount) * 100) > 0;
        })->values();

        if ($eligibleDeals->isEmpty()) {
            return [];
        }

        $dealIds = $eligibleDeals->pluck('id')->map(static fn ($id): int => (int) $id)->unique()->values()->all();
        $contactIds = $eligibleDeals->pluck('contact_id')->filter()->map(static fn ($id): int => (int) $id)->unique()->values()->all();
        $orgIds = $eligibleDeals->pluck('organization_id')->map(static fn ($id): int => (int) $id)->unique()->values()->all();

        $convertedLeadByDeal = Lead::withoutGlobalScope(OrganizationScope::class)
            ->whereIn('organization_id', $orgIds)
            ->whereIn('converted_deal_id', $dealIds)
            ->pluck('id', 'converted_deal_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $leadIds = array_values(array_unique(array_values($convertedLeadByDeal)));

        $allTouchpoints = Touchpoint::withoutGlobalScope(OrganizationScope::class)
            ->whereIn('organization_id', $orgIds)
            ->whereNotNull('tracking_link_id')
            ->where(function ($query) use ($dealIds, $leadIds, $contactIds): void {
                $query->whereIn('deal_id', $dealIds);

                if ($leadIds !== []) {
                    $query->orWhereIn('lead_id', $leadIds);
                }

                if ($contactIds !== []) {
                    $query->orWhere(function ($contactQuery) use ($contactIds): void {
                        $contactQuery->whereIn('contact_id', $contactIds)
                            ->whereNull('deal_id');
                    });
                }
            })
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        $byDeal = [];
        $byLead = [];
        $byContactNoDeal = [];

        foreach ($allTouchpoints as $tp) {
            if ($tp->deal_id !== null) {
                $byDeal[(int) $tp->organization_id][(int) $tp->deal_id][] = $tp;
            }
            if ($tp->lead_id !== null) {
                $byLead[(int) $tp->organization_id][(int) $tp->lead_id][] = $tp;
            }
            if ($tp->contact_id !== null && $tp->deal_id === null) {
                $byContactNoDeal[(int) $tp->organization_id][(int) $tp->contact_id][] = $tp;
            }
        }

        $results = [];

        foreach ($eligibleDeals as $deal) {
            $orgId = (int) $deal->organization_id;
            $dealId = (int) $deal->id;
            $convertedLeadId = $convertedLeadByDeal[$dealId] ?? null;

            $merged = [];
            foreach ($byDeal[$orgId][$dealId] ?? [] as $tp) {
                $merged[$tp->id] = $tp;
            }
            if ($convertedLeadId !== null) {
                foreach ($byLead[$orgId][$convertedLeadId] ?? [] as $tp) {
                    $merged[$tp->id] = $tp;
                }
            }
            if ($deal->contact_id !== null) {
                foreach ($byContactNoDeal[$orgId][(int) $deal->contact_id] ?? [] as $tp) {
                    $merged[$tp->id] = $tp;
                }
            }

            if ($merged === []) {
                continue;
            }

            $touchpoints = collect(array_values($merged))
                ->sort(static function (Touchpoint $a, Touchpoint $b): int {
                    $aTime = $a->occurred_at?->getTimestamp() ?? 0;
                    $bTime = $b->occurred_at?->getTimestamp() ?? 0;

                    return $aTime !== $bTime ? ($aTime <=> $bTime) : ($a->id <=> $b->id);
                })
                ->values();

            $hasPreDeal = $touchpoints->contains(
                static fn (Touchpoint $tp): bool => $tp->event_milestone !== 'deal_won',
            );
            if ($hasPreDeal) {
                $touchpoints = $touchpoints
                    ->reject(static fn (Touchpoint $tp): bool => $tp->event_milestone === 'deal_won')
                    ->values();
            }

            $seenClickIds = [];
            $touchpoints = $touchpoints->filter(function (Touchpoint $tp) use (&$seenClickIds): bool {
                if ($tp->link_click_id === null) {
                    return true;
                }
                $clickId = (int) $tp->link_click_id;
                if (isset($seenClickIds[$clickId])) {
                    return false;
                }
                $seenClickIds[$clickId] = true;

                return true;
            })->values();

            if ($touchpoints->isEmpty()) {
                continue;
            }

            $totalCents = (int) round(((float) $deal->amount) * 100);

            if ($model === 'first_touch') {
                /** @var Touchpoint $first */
                $first = $touchpoints->first();
                $results[$dealId] = [[
                    'tracking_link_id' => (int) $first->tracking_link_id,
                    'touchpoint_id' => (int) $first->id,
                    'cents' => $totalCents,
                    'amount' => round($totalCents / 100, 2),
                ]];
                continue;
            }

            if ($model === 'last_touch') {
                /** @var Touchpoint $last */
                $last = $touchpoints->last();
                $results[$dealId] = [[
                    'tracking_link_id' => (int) $last->tracking_link_id,
                    'touchpoint_id' => (int) $last->id,
                    'cents' => $totalCents,
                    'amount' => round($totalCents / 100, 2),
                ]];
                continue;
            }

            $count = $touchpoints->count();
            $baseCents = intdiv($totalCents, $count);
            $remainder = $totalCents % $count;
            $dealAllocations = [];
            foreach ($touchpoints as $index => $tp) {
                $cents = $baseCents + ($index < $remainder ? 1 : 0);
                $dealAllocations[] = [
                    'tracking_link_id' => (int) $tp->tracking_link_id,
                    'touchpoint_id' => (int) $tp->id,
                    'cents' => $cents,
                    'amount' => round($cents / 100, 2),
                ];
            }
            $results[$dealId] = $dealAllocations;
        }

        return $results;
    }

    /**
     * Aggregate attributed revenue, clicks, leads, won deals, and ROAS per tracking link.
     *
     * @return array<int, array{
     *     tracking_link_id: int,
     *     code: string,
     *     name: string,
     *     channel: string,
     *     ad_spend: float,
     *     clicks_count: int,
     *     leads_count: int,
     *     won_deals_count: int,
     *     attributed_cents: int,
     *     attributed_revenue: float,
     *     roas: float|null
     * }>
     */
    public function aggregateByTrackingLink(int $organizationId, string $model = 'first_touch'): array
    {
        if (! in_array($model, self::MODELS, true)) {
            throw new InvalidArgumentException("Unsupported attribution model [{$model}].");
        }

        $links = TrackingLink::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organizationId)
            ->withCount('clicks')
            ->orderBy('id')
            ->get();

        $leadCountsByLink = Touchpoint::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organizationId)
            ->whereNotNull('tracking_link_id')
            ->whereNotNull('lead_id')
            ->selectRaw('tracking_link_id, COUNT(DISTINCT lead_id) as leads_count')
            ->groupBy('tracking_link_id')
            ->pluck('leads_count', 'tracking_link_id');

        $centsByLink = [];
        $wonDealsByLink = [];

        $wonDeals = Deal::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organizationId)
            ->with('pipelineStage')
            ->whereHas('pipelineStage', static fn ($q) => $q->where('category', 'won'))
            ->get();

        $allocationsByDeal = $this->attributeDealsBatch($wonDeals, $model);

        foreach ($allocationsByDeal as $allocations) {
            $dealLinkIds = [];

            foreach ($allocations as $allocation) {
                $linkId = $allocation['tracking_link_id'];
                $centsByLink[$linkId] = ($centsByLink[$linkId] ?? 0) + $allocation['cents'];
                $dealLinkIds[$linkId] = true;
            }

            foreach (array_keys($dealLinkIds) as $linkId) {
                $wonDealsByLink[$linkId] = ($wonDealsByLink[$linkId] ?? 0) + 1;
            }
        }

        return $links->map(function (TrackingLink $link) use ($centsByLink, $wonDealsByLink, $leadCountsByLink): array {
            $cents = (int) ($centsByLink[$link->id] ?? 0);
            $revenue = round($cents / 100, 2);
            $adSpend = round((float) $link->ad_spend, 2);

            return [
                'tracking_link_id' => (int) $link->id,
                'code' => $link->code,
                'name' => $link->name,
                'channel' => $link->channel,
                'ad_spend' => $adSpend,
                'clicks_count' => (int) $link->clicks_count,
                'leads_count' => (int) ($leadCountsByLink[$link->id] ?? 0),
                'won_deals_count' => (int) ($wonDealsByLink[$link->id] ?? 0),
                'attributed_cents' => $cents,
                'attributed_revenue' => $revenue,
                'roas' => $adSpend > 0 ? round($revenue / $adSpend, 2) : null,
            ];
        })->values()->all();
    }
}
