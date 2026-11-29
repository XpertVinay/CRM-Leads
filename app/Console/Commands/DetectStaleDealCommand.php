<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Modules\Pipeline\Services\StaleDealSlaService;
use App\Modules\Tracking\Services\JobTrackingService;
use Illuminate\Console\Command;

class DetectStaleDealCommand extends Command
{
    protected $signature = 'crm:detect-stale-deals {--org= : Organization ID to check (checks all if omitted)}';

    protected $description = 'Detect and flag deals that have exceeded their stage SLA threshold';

    public function handle(StaleDealSlaService $slaService, JobTrackingService $jobTracking): int
    {
        $orgId = $this->option('org');
        $run = $jobTracking->startRun(
            jobName: 'stale_deal_sla',
            jobClass: self::class,
            organizationId: $orgId !== null ? (int) $orgId : null,
        );

        try {
            if ($orgId !== null) {
                $flagged = $slaService->detectAndFlagStaleDeals((int) $orgId);
                $jobTracking->completeRun($run, $flagged, $flagged, 0, ['organization_id' => (int) $orgId, 'flagged' => $flagged]);
                $this->info("Flagged {$flagged} stale deal(s) for organization #{$orgId}.");

                return self::SUCCESS;
            }

            $totalFlagged = 0;
            $organizations = Organization::withoutGlobalScopes()->get();

            foreach ($organizations as $org) {
                $flagged = $slaService->detectAndFlagStaleDeals((int) $org->id);
                if ($flagged > 0) {
                    $this->line("  Org #{$org->id} ({$org->name}): {$flagged} stale deal(s).");
                }
                $totalFlagged += $flagged;
            }

            $jobTracking->completeRun($run, $totalFlagged, $totalFlagged, 0, [
                'organizations_scanned' => $organizations->count(),
                'flagged' => $totalFlagged,
            ]);

            $this->info("Total: flagged {$totalFlagged} stale deal(s) across {$organizations->count()} organization(s).");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $jobTracking->failRun($run, $e);
            throw $e;
        }
    }
}
