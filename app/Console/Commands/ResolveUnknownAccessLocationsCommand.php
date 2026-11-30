<?php

namespace App\Console\Commands;

use App\Modules\Tenancy\Models\UserAccessLog;
use App\Modules\Tenancy\Services\UserAccessTrackingService;
use Illuminate\Console\Command;

class ResolveUnknownAccessLocationsCommand extends Command
{
    protected $signature = 'crm:resolve-access-locations {--limit=500 : Maximum number of unknown access logs to resolve}';

    protected $description = 'Backfill location metadata for access logs recorded with Unknown / XX';

    public function handle(UserAccessTrackingService $trackingService): int
    {
        $limit = max(1, (int) $this->option('limit'));

        $logs = UserAccessLog::query()
            ->whereNotNull('ip_address')
            ->where('ip_address', '!=', '')
            ->where(function ($query): void {
                $query->where('country_code', 'XX')
                    ->orWhere('city', 'Unknown');
            })
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $updated = 0;

        foreach ($logs as $log) {
            $location = $trackingService->resolveLocation(null, (string) $log->ip_address);
            if ($location['country_code'] === 'XX' && $location['city'] === 'Unknown') {
                continue;
            }

            $log->forceFill([
                'country' => $location['country'],
                'country_code' => $location['country_code'],
                'region' => $location['region'],
                'city' => $location['city'],
                'latitude' => $location['latitude'],
                'longitude' => $location['longitude'],
                'timezone' => $location['timezone'],
            ])->save();

            $updated++;
        }

        $this->info("Resolved location for {$updated} of {$logs->count()} access log(s).");

        return self::SUCCESS;
    }
}
