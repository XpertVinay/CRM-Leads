@extends('layouts.crm')

@section('title', __('Platform Reports & Job Tracking') . ' — ' . __('Superadmin'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Platform Reports & Background Job Tracking') }}</h1>
            <p class="crm-muted" style="margin:0;">
                {{ __('Consolidated invoicing, revenue, follow-up alert dispatch, and background job execution metrics across all organizations.') }}
            </p>
        </div>
        <div class="crm-toolbar">
            <button type="button" id="sa-rep-followup-job-btn" class="crm-btn crm-btn-secondary crm-btn-sm">
                {{ __('Run Follow-up Alert Job') }}
            </button>
            <button type="button" id="sa-rep-overdue-job-btn" class="crm-btn crm-btn-secondary crm-btn-sm">
                {{ __('Run Overdue Invoice Job') }}
            </button>
            <a href="{{ route('superadmin.reports.export') }}" class="crm-btn crm-btn-primary crm-btn-sm">
                {{ __('Export Platform Report CSV') }}
            </a>
        </div>
    </div>

    <div class="crm-card crm-mb-2">
        <form id="sa-report-filter-form" class="crm-toolbar">
            <select name="organization_id" id="sa-rep-org" class="crm-select" style="max-width:220px;">
                <option value="">{{ __('All Organizations') }}</option>
                @foreach($organizations as $org)
                    <option value="{{ $org->id }}">{{ $org->name }}</option>
                @endforeach
            </select>
            <input type="date" name="date_from" id="sa-rep-from" class="crm-input" style="max-width:160px;">
            <input type="date" name="date_to" id="sa-rep-to" class="crm-input" style="max-width:160px;">
            <button type="submit" class="crm-btn crm-btn-primary crm-btn-sm">{{ __('Apply Filters') }}</button>
        </form>
    </div>

    <div class="crm-kpi-grid">
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Total Billed') }}</div>
            <div class="crm-kpi-value" id="rep-kpi-billed">{{ number_format(($summary['kpis']['total_billed_paise'] ?? 0) / 100, 2) }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Paid Revenue') }}</div>
            <div class="crm-kpi-value" id="rep-kpi-paid">{{ number_format(($summary['kpis']['paid_paise'] ?? 0) / 100, 2) }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Overdue Invoices') }}</div>
            <div class="crm-kpi-value" id="rep-kpi-overdue">{{ $summary['kpis']['overdue_count'] ?? 0 }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Follow-up Alerts Sent') }}</div>
            <div class="crm-kpi-value" id="rep-kpi-fu-alerts">{{ $summary['follow_up_alerts']['total_alerts_dispatched'] ?? 0 }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Job Runs (Completed)') }}</div>
            <div class="crm-kpi-value" id="rep-kpi-jobs">{{ $summary['job_tracking']['completed_runs'] ?? 0 }}</div>
        </div>
    </div>

    <div class="crm-card crm-mb-2">
        <h2 class="crm-card-title">{{ __('Organization-by-Organization Invoicing & Follow-up Tracking') }}</h2>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Organization') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Invoices') }}</th>
                        <th>{{ __('Total Billed') }}</th>
                        <th>{{ __('Paid') }}</th>
                        <th>{{ __('Tax Collected') }}</th>
                        <th>{{ __('Overdue') }}</th>
                        <th>{{ __('Follow-ups') }}</th>
                        <th>{{ __('Alerts Sent') }}</th>
                    </tr>
                </thead>
                <tbody id="sa-rep-org-tbody">
                    @foreach(($summary['by_organization'] ?? []) as $row)
                        <tr>
                            <td>
                                <a href="{{ route('superadmin.invoices.index', ['organization_id' => $row['organization_id']]) }}">
                                    <strong>{{ $row['organization_name'] }}</strong>
                                </a>
                            </td>
                            <td><span class="crm-badge">{{ strtoupper($row['organization_status']) }}</span></td>
                            <td>{{ $row['invoices_count'] }}</td>
                            <td>{{ $row['currency'] }} {{ number_format(($row['total_billed_paise'] ?? 0) / 100, 2) }}</td>
                            <td>{{ $row['currency'] }} {{ number_format(($row['paid_paise'] ?? 0) / 100, 2) }}</td>
                            <td>{{ $row['currency'] }} {{ number_format(($row['tax_collected_paise'] ?? 0) / 100, 2) }}</td>
                            <td>{{ $row['overdue_count'] }}</td>
                            <td>{{ $row['follow_ups_count'] }}</td>
                            <td>{{ $row['follow_up_alerts_sent'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="crm-card">
        <h2 class="crm-card-title">{{ __('Background Job Execution History') }}</h2>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Run #') }}</th>
                        <th>{{ __('Job Name') }}</th>
                        <th>{{ __('Organization') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Processed') }}</th>
                        <th>{{ __('Alerts Sent') }}</th>
                        <th>{{ __('Invoices') }}</th>
                        <th>{{ __('Duration') }}</th>
                        <th>{{ __('Finished At') }}</th>
                    </tr>
                </thead>
                <tbody id="sa-rep-jobs-tbody">
                    @forelse($jobRuns as $run)
                        <tr>
                            <td>#{{ $run->id }}</td>
                            <td><code>{{ $run->job_name }}</code></td>
                            <td>{{ $run->organization?->name ?? __('Platform-wide') }}</td>
                            <td><span class="crm-badge">{{ strtoupper($run->status) }}</span></td>
                            <td>{{ $run->records_processed }}</td>
                            <td>{{ $run->alerts_sent }}</td>
                            <td>{{ $run->invoices_generated }}</td>
                            <td>{{ $run->duration_ms !== null ? $run->duration_ms . ' ms' : '—' }}</td>
                            <td>{{ $run->finished_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="crm-muted">{{ __('No background job runs recorded yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            function refreshPlatformReports() {
                $.get('/ajax/superadmin/reports', {
                    organization_id: $('#sa-rep-org').val(),
                    date_from: $('#sa-rep-from').val(),
                    date_to: $('#sa-rep-to').val()
                }, function (resp) {
                    var s = resp.summary || {};
                    var k = s.kpis || {};
                    var fu = s.follow_up_alerts || {};
                    var jt = s.job_tracking || {};
                    $('#rep-kpi-billed').text((Number(k.total_billed_paise || 0) / 100).toFixed(2));
                    $('#rep-kpi-paid').text((Number(k.paid_paise || 0) / 100).toFixed(2));
                    $('#rep-kpi-overdue').text(k.overdue_count || 0);
                    $('#rep-kpi-fu-alerts').text(fu.total_alerts_dispatched || 0);
                    $('#rep-kpi-jobs').text(jt.completed_runs || 0);

                    var runs = resp.job_runs || [];
                    if (runs.length) {
                        $('#sa-rep-jobs-tbody').html(runs.map(function (r) {
                            var org = r.organization ? r.organization.name : CRM.t('Platform-wide');
                            return '<tr><td>#' + r.id + '</td><td><code>' + CRM.escapeHtml(r.job_name) + '</code></td><td>' + CRM.escapeHtml(org) + '</td><td><span class="crm-badge">' + CRM.escapeHtml(String(r.status).toUpperCase()) + '</span></td><td>' + r.records_processed + '</td><td>' + r.alerts_sent + '</td><td>' + r.invoices_generated + '</td><td>' + (r.duration_ms !== null ? r.duration_ms + ' ' + CRM.t('ms') : '—') + '</td><td>' + CRM.escapeHtml(r.finished_at || '—') + '</td></tr>';
                        }).join(''));
                    }
                });
            }

            $('#sa-report-filter-form').on('submit', function (e) {
                e.preventDefault();
                refreshPlatformReports();
            });

            $('#sa-rep-followup-job-btn').on('click', function () {
                $.post('/ajax/superadmin/follow-ups/alerts/run', { organization_id: $('#sa-rep-org').val() })
                    .done(function (resp) {
                        CrmUi.flash(resp.message || CRM.t('Follow-up alert job queued.'));
                        setTimeout(refreshPlatformReports, 400);
                    });
            });

            $('#sa-rep-overdue-job-btn').on('click', function () {
                $.post('/ajax/superadmin/invoices/alerts/run', { organization_id: $('#sa-rep-org').val() })
                    .done(function (resp) {
                        CrmUi.flash(resp.message || CRM.t('Overdue invoice job queued.'));
                        setTimeout(refreshPlatformReports, 400);
                    });
            });
        });
    </script>
@endpush
