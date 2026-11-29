@extends('layouts.crm')

@section('title', 'Reports — CRM')

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">Reports &amp; Exports</h1>
            <p class="crm-muted">Organization-scoped acquisition, campaign, employee, invoicing, follow-up alert, and background job reports.</p>
        </div>
        <div class="crm-toolbar">
            <a href="{{ route('reports.export', ['type' => 'campaigns']) }}" class="crm-btn crm-btn-secondary">Export
                Campaigns CSV</a>
            <a href="{{ route('reports.export', ['type' => 'employees']) }}" class="crm-btn crm-btn-secondary">Export
                Employees CSV</a>
            @if(!empty($canViewInvoicingReports))
                <a href="{{ route('reports.export', ['type' => 'invoices']) }}" class="crm-btn crm-btn-secondary">Export
                    Invoices CSV</a>
            @endif
            <a href="{{ route('reports.export', ['type' => 'job_runs']) }}" class="crm-btn crm-btn-secondary">Export
                Job Runs CSV</a>
            <a href="{{ route('leads.export') }}" class="crm-btn crm-btn-primary">Export Leads CSV</a>
        </div>
    </div>

    <div class="crm-card crm-mb-2">
        <div class="crm-toolbar">
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="campaigns">Campaign
                Performance</button>
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="employees">Employee
                Performance</button>
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="acquisition">Lead
                Acquisition &amp; Conversion</button>
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="follow_ups">Follow-up
                &amp; Alerts</button>
            @if(!empty($canViewInvoicingReports))
                <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="invoicing">Invoicing
                    &amp; Revenue</button>
            @endif
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="job_tracking">Background
                Jobs</button>
            @if(!empty($isSuperadmin))
                <a href="{{ route('superadmin.reports.index') }}" class="crm-btn crm-btn-primary crm-btn-sm">Platform Reports (All Orgs)</a>
            @endif
        </div>
    </div>

    <div class="crm-card" id="report-output">
        <p class="crm-muted">Loading report...</p>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            function loadReport(type) {
                $.get('/ajax/reports', { type: type }, function (resp) {
                    var data = resp.data;
                    if (type === 'campaigns') {
                        var html = '<div class="crm-table-wrap"><table class="crm-table"><thead><tr><th>Campaign</th><th>Platform</th><th>Clicks</th><th>Leads</th><th>Qualified</th><th>Won</th><th>Conv %</th><th>Revenue</th></tr></thead><tbody>';
                        if (!data.length) html += '<tr><td colspan="8" class="crm-muted">No campaigns found.</td></tr>';
                        $.each(data, function (_i, c) {
                            var m = c.metrics || {};
                            html += '<tr><td>' + CRM.escapeHtml(c.name) + '</td><td>' + CRM.escapeHtml(c.platform) + '</td><td>' + (m.clicks || 0) + '</td><td>' + (m.leads || 0) + '</td><td>' + (m.qualified_leads || 0) + '</td><td>' + (m.won_deals || 0) + '</td><td>' + (m.conversion_rate || 0) + '%</td><td>' + (m.revenue || 0) + '</td></tr>';
                        });
                        html += '</tbody></table></div>';
                        $('#report-output').html(html);
                    } else if (type === 'employees') {
                        var html = '<div class="crm-table-wrap"><table class="crm-table"><thead><tr><th>Employee</th><th>Leads</th><th>Won Deals</th><th>Revenue</th><th>Activities</th></tr></thead><tbody>';
                        if (!data.length) html += '<tr><td colspan="5" class="crm-muted">No employee metrics found.</td></tr>';
                        $.each(data, function (_i, r) {
                            html += '<tr><td>' + $('<div>').text(r.user_name || r.name || 'Member').html() + '</td><td>' + (r.leads_count || 0) + '</td><td>' + (r.won_deals || 0) + '</td><td>' + (r.won_revenue || 0) + '</td><td>' + (r.activities_count || 0) + '</td></tr>';
                        });
                        html += '</tbody></table></div>';
                        $('#report-output').html(html);
                    } else if (type === 'follow_ups') {
                        $('#report-output').html('<div class="crm-kpi-grid">' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Overdue</div><div class="crm-kpi-value">' + (data.overdue || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Due Today</div><div class="crm-kpi-value">' + (data.today || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Upcoming</div><div class="crm-kpi-value">' + (data.upcoming || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Completed</div><div class="crm-kpi-value">' + (data.completed || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Alerted Follow-ups</div><div class="crm-kpi-value">' + (data.alerted || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Total Alerts Sent</div><div class="crm-kpi-value">' + (data.total_alerts_dispatched || 0) + '</div></div>' +
                            '</div>');
                    } else if (type === 'invoicing') {
                        var k = data.kpis || {};
                        var monthly = data.monthly_breakdown || [];
                        var html = '<div class="crm-kpi-grid" style="margin-bottom:1rem;">' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Total Invoices</div><div class="crm-kpi-value">' + (k.total_invoices || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Total Billed</div><div class="crm-kpi-value">' + ((k.total_billed_paise || 0) / 100).toFixed(2) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Paid</div><div class="crm-kpi-value">' + ((k.paid_paise || 0) / 100).toFixed(2) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Outstanding</div><div class="crm-kpi-value">' + ((k.outstanding_paise || 0) / 100).toFixed(2) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Overdue</div><div class="crm-kpi-value">' + (k.overdue_count || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Tax Collected</div><div class="crm-kpi-value">' + ((k.tax_collected_paise || 0) / 100).toFixed(2) + '</div></div>' +
                            '</div>';
                        html += '<div class="crm-table-wrap"><table class="crm-table"><thead><tr><th>Month</th><th>Invoices</th><th>Billed</th><th>Paid</th></tr></thead><tbody>';
                        if (!monthly.length) html += '<tr><td colspan="4" class="crm-muted">No invoice history yet.</td></tr>';
                        $.each(monthly, function (_i, m) {
                            html += '<tr><td>' + CRM.escapeHtml(m.month) + '</td><td>' + m.count + '</td><td>' + (m.billed_paise / 100).toFixed(2) + '</td><td>' + (m.paid_paise / 100).toFixed(2) + '</td></tr>';
                        });
                        html += '</tbody></table></div>';
                        $('#report-output').html(html);
                    } else if (type === 'job_tracking') {
                        var m = data.metrics || {};
                        var runs = data.runs || [];
                        var html = '<div class="crm-kpi-grid" style="margin-bottom:1rem;">' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Total Runs</div><div class="crm-kpi-value">' + (m.total_runs || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Completed</div><div class="crm-kpi-value">' + (m.completed_runs || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Failed</div><div class="crm-kpi-value">' + (m.failed_runs || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Alerts Sent</div><div class="crm-kpi-value">' + (m.alerts_sent || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Invoices Generated</div><div class="crm-kpi-value">' + (m.invoices_generated || 0) + '</div></div>' +
                            '</div>';
                        html += '<div class="crm-table-wrap"><table class="crm-table"><thead><tr><th>Run #</th><th>Job</th><th>Status</th><th>Processed</th><th>Alerts</th><th>Invoices</th><th>Duration</th></tr></thead><tbody>';
                        if (!runs.length) html += '<tr><td colspan="7" class="crm-muted">No background job runs recorded yet.</td></tr>';
                        $.each(runs, function (_i, r) {
                            html += '<tr><td>#' + r.id + '</td><td><code>' + CRM.escapeHtml(r.job_name) + '</code></td><td><span class="crm-badge">' + CRM.escapeHtml(String(r.status).toUpperCase()) + '</span></td><td>' + r.records_processed + '</td><td>' + r.alerts_sent + '</td><td>' + r.invoices_generated + '</td><td>' + (r.duration_ms !== null ? r.duration_ms + ' ms' : '—') + '</td></tr>';
                        });
                        html += '</tbody></table></div>';
                        $('#report-output').html(html);
                    } else {
                        var k = data.kpis || {};
                        $('#report-output').html('<div class="crm-kpi-grid">' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Total Leads</div><div class="crm-kpi-value">' + (k.total_leads || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Qualified</div><div class="crm-kpi-value">' + (k.qualified_leads || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Won Deals</div><div class="crm-kpi-value">' + (k.won_deals || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">Conversion Rate</div><div class="crm-kpi-value">' + (k.conversion_rate || 0) + '%</div></div>' +
                            '</div>');
                    }
                });
            }

            $('.report-tab').on('click', function () {
                loadReport($(this).data('type'));
            });

            loadReport('campaigns');
        });
    </script>
@endpush
