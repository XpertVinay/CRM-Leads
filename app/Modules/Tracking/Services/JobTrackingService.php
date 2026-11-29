<?php

namespace App\Modules\Tracking\Services;

use App\Modules\Tracking\Models\BackgroundJobRun;
use Illuminate\Support\Collection;
use Throwable;

class JobTrackingService
{
    public function createQueuedRun(
        string $jobName,
        string $jobClass,
        ?int $organizationId = null,
        ?int $triggeredByUserId = null,
        string $queue = 'default',
    ): BackgroundJobRun {
        return BackgroundJobRun::query()->create([
            'organization_id' => $organizationId,
            'triggered_by_user_id' => $triggeredByUserId,
            'job_name' => $jobName,
            'job_class' => $jobClass,
            'queue' => $queue,
            'status' => 'queued',
        ]);
    }

    public function startRun(
        string $jobName,
        string $jobClass,
        ?int $organizationId = null,
        ?int $triggeredByUserId = null,
        string $queue = 'default',
        ?BackgroundJobRun $existingRun = null,
    ): BackgroundJobRun {
        if ($existingRun instanceof BackgroundJobRun) {
            $existingRun->update([
                'status' => 'running',
                'started_at' => $existingRun->started_at ?? now('UTC'),
                'error_message' => null,
            ]);

            return $existingRun->fresh();
        }

        return BackgroundJobRun::query()->create([
            'organization_id' => $organizationId,
            'triggered_by_user_id' => $triggeredByUserId,
            'job_name' => $jobName,
            'job_class' => $jobClass,
            'queue' => $queue,
            'status' => 'running',
            'started_at' => now('UTC'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function completeRun(
        BackgroundJobRun $run,
        int $recordsProcessed = 0,
        int $alertsSent = 0,
        int $invoicesGenerated = 0,
        array $summary = [],
    ): BackgroundJobRun {
        $finishedAt = now('UTC');
        $startedAt = $run->started_at ?? $run->created_at ?? $finishedAt;
        $durationMs = (int) max(0, $startedAt->diffInMilliseconds($finishedAt));

        $run->update([
            'status' => 'completed',
            'records_processed' => $recordsProcessed,
            'alerts_sent' => $alertsSent,
            'invoices_generated' => $invoicesGenerated,
            'summary' => $summary,
            'finished_at' => $finishedAt,
            'duration_ms' => $durationMs,
        ]);

        return $run->fresh();
    }

    public function failRun(BackgroundJobRun $run, Throwable $exception): BackgroundJobRun
    {
        $finishedAt = now('UTC');
        $startedAt = $run->started_at ?? $run->created_at ?? $finishedAt;
        $durationMs = (int) max(0, $startedAt->diffInMilliseconds($finishedAt));

        $run->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
            'finished_at' => $finishedAt,
            'duration_ms' => $durationMs,
        ]);

        return $run->fresh();
    }

    /**
     * @return Collection<int, BackgroundJobRun>
     */
    public function recentRuns(?int $organizationId = null, int $limit = 30): Collection
    {
        $query = BackgroundJobRun::query()
            ->with(['organization:id,name,slug', 'triggeredBy:id,name'])
            ->orderByDesc('id')
            ->limit($limit);

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        return $query->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function metrics(?int $organizationId = null): array
    {
        $base = BackgroundJobRun::query();
        if ($organizationId !== null) {
            $base->where('organization_id', $organizationId);
        }

        $totalRuns = (clone $base)->count();
        $completedRuns = (clone $base)->where('status', 'completed')->count();
        $failedRuns = (clone $base)->where('status', 'failed')->count();
        $pendingRuns = (clone $base)->whereIn('status', ['queued', 'running'])->count();
        $alertsSent = (int) (clone $base)->sum('alerts_sent');
        $invoicesGenerated = (int) (clone $base)->sum('invoices_generated');
        $recordsProcessed = (int) (clone $base)->sum('records_processed');
        $lastRun = (clone $base)->latest('id')->first(['id', 'job_name', 'status', 'finished_at', 'created_at']);

        $byJob = (clone $base)
            ->selectRaw('job_name, COUNT(*) as runs_count, SUM(alerts_sent) as total_alerts, SUM(invoices_generated) as total_invoices, SUM(records_processed) as total_records')
            ->groupBy('job_name')
            ->orderBy('job_name')
            ->get()
            ->map(static fn ($row): array => [
                'job_name' => (string) $row->job_name,
                'runs_count' => (int) $row->runs_count,
                'total_alerts' => (int) $row->total_alerts,
                'total_invoices' => (int) $row->total_invoices,
                'total_records' => (int) $row->total_records,
            ])
            ->values()
            ->all();

        return [
            'total_runs' => $totalRuns,
            'completed_runs' => $completedRuns,
            'failed_runs' => $failedRuns,
            'pending_runs' => $pendingRuns,
            'alerts_sent' => $alertsSent,
            'invoices_generated' => $invoicesGenerated,
            'records_processed' => $recordsProcessed,
            'last_run' => $lastRun,
            'by_job' => $byJob,
        ];
    }
}
