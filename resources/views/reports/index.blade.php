@extends('layouts.crm')

@section('title', __('Reports') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Reports & Exports') }}</h1>
            <p class="crm-muted">{{ __('Organization-scoped acquisition, campaign, employee, invoicing, follow-up alert, and background job reports.') }}</p>
        </div>
        <div class="crm-toolbar">
            <a href="{{ route('reports.export', ['type' => 'campaigns']) }}" class="crm-btn crm-btn-secondary">{{ __('Export Campaigns CSV') }}</a>
            <a href="{{ route('reports.export', ['type' => 'employees']) }}" class="crm-btn crm-btn-secondary">{{ __('Export Employees CSV') }}</a>
            @if(!empty($canViewInvoicingReports))
                <a href="{{ route('reports.export', ['type' => 'invoices']) }}" class="crm-btn crm-btn-secondary">{{ __('Export Invoices CSV') }}</a>
            @endif
            <a href="{{ route('reports.export', ['type' => 'job_runs']) }}" class="crm-btn crm-btn-secondary">{{ __('Export Job Runs CSV') }}</a>
            <a href="{{ route('leads.export') }}" class="crm-btn crm-btn-primary">{{ __('Export Leads CSV') }}</a>
        </div>
    </div>

    <div class="crm-card crm-mb-2">
        <div class="crm-toolbar">
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="campaigns">{{ __('Campaign Performance') }}</button>
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="employees">{{ __('Employee Performance') }}</button>
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="acquisition">{{ __('Lead Acquisition & Conversion') }}</button>
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="follow_ups">{{ __('Follow-up & Alerts') }}</button>
            @if(!empty($canViewInvoicingReports))
                <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="invoicing">{{ __('Invoicing & Revenue') }}</button>
            @endif
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm report-tab" data-type="job_tracking">{{ __('Background Jobs') }}</button>
            @if(!empty($isSuperadmin))
                <a href="{{ route('superadmin.reports.index') }}" class="crm-btn crm-btn-primary crm-btn-sm">{{ __('Platform Reports (All Orgs)') }}</a>
            @endif
        </div>
    </div>

    <div class="crm-card" id="report-output">
        <p class="crm-muted">{{ __('Loading report...') }}</p>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            function loadReport(type) {
                $.get('/ajax/reports', { type: type }, function (resp) {
                    var data = resp.data;
                    var esc = CRM.escapeHtml;
                    var t = CRM.t;
                    if (type === 'campaigns') {
                        var html = '<div class="crm-table-wrap"><table class="crm-table"><thead><tr><th>' + esc(t('Campaign')) + '</th><th>' + esc(t('Platform')) + '</th><th>' + esc(t('Clicks')) + '</th><th>' + esc(t('Leads')) + '</th><th>' + esc(t('Qualified')) + '</th><th>' + esc(t('Won')) + '</th><th>' + esc(t('Conv %')) + '</th><th>' + esc(t('Revenue')) + '</th></tr></thead><tbody>';
                        if (!data.length) html += '<tr><td colspan="8" class="crm-muted">' + esc(t('No campaigns found.')) + '</td></tr>';
                        $.each(data, function (_i, c) {
                            var m = c.metrics || {};
                            html += '<tr><td>' + esc(c.name) + '</td><td>' + esc(c.platform) + '</td><td>' + (m.clicks || 0) + '</td><td>' + (m.leads || 0) + '</td><td>' + (m.qualified_leads || 0) + '</td><td>' + (m.won_deals || 0) + '</td><td>' + (m.conversion_rate || 0) + '%</td><td>' + (m.revenue || 0) + '</td></tr>';
                        });
                        html += '</tbody></table></div>';
                        $('#report-output').html(html);
                    } else if (type === 'employees') {
                        var html = '<div class="crm-table-wrap"><table class="crm-table"><thead><tr><th>' + esc(t('Employee')) + '</th><th>' + esc(t('Leads')) + '</th><th>' + esc(t('Won Deals')) + '</th><th>' + esc(t('Revenue')) + '</th><th>' + esc(t('Activities')) + '</th></tr></thead><tbody>';
                        if (!data.length) html += '<tr><td colspan="5" class="crm-muted">' + esc(t('No employee metrics found.')) + '</td></tr>';
                        $.each(data, function (_i, r) {
                            html += '<tr><td>' + esc(r.user_name || r.name || t('Member')) + '</td><td>' + (r.leads_count || 0) + '</td><td>' + (r.won_deals || 0) + '</td><td>' + (r.won_revenue || 0) + '</td><td>' + (r.activities_count || 0) + '</td></tr>';
                        });
                        html += '</tbody></table></div>';
                        $('#report-output').html(html);
                    } else if (type === 'follow_ups') {
                        $('#report-output').html('<div class="crm-kpi-grid">' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Overdue')) + '</div><div class="crm-kpi-value">' + (data.overdue || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Due Today')) + '</div><div class="crm-kpi-value">' + (data.today || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Upcoming')) + '</div><div class="crm-kpi-value">' + (data.upcoming || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Completed')) + '</div><div class="crm-kpi-value">' + (data.completed || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Alerted Follow-ups')) + '</div><div class="crm-kpi-value">' + (data.alerted || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Total Alerts Sent')) + '</div><div class="crm-kpi-value">' + (data.total_alerts_dispatched || 0) + '</div></div>' +
                            '</div>');
                    } else if (type === 'invoicing') {
                        var k = data.kpis || {};
                        var monthly = data.monthly_breakdown || [];
                        var html = '<div class="crm-kpi-grid" style="margin-bottom:1rem;">' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Total Invoices')) + '</div><div class="crm-kpi-value">' + (k.total_invoices || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Total Billed')) + '</div><div class="crm-kpi-value">' + ((k.total_billed_paise || 0) / 100).toFixed(2) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Paid')) + '</div><div class="crm-kpi-value">' + ((k.paid_paise || 0) / 100).toFixed(2) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Outstanding')) + '</div><div class="crm-kpi-value">' + ((k.outstanding_paise || 0) / 100).toFixed(2) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Overdue')) + '</div><div class="crm-kpi-value">' + (k.overdue_count || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Tax Collected')) + '</div><div class="crm-kpi-value">' + ((k.tax_collected_paise || 0) / 100).toFixed(2) + '</div></div>' +
                            '</div>';
                        html += '<div class="crm-table-wrap"><table class="crm-table"><thead><tr><th>' + esc(t('Month')) + '</th><th>' + esc(t('Invoices')) + '</th><th>' + esc(t('Billed')) + '</th><th>' + esc(t('Paid')) + '</th></tr></thead><tbody>';
                        if (!monthly.length) html += '<tr><td colspan="4" class="crm-muted">' + esc(t('No invoice history yet.')) + '</td></tr>';
                        $.each(monthly, function (_i, m) {
                            html += '<tr><td>' + esc(m.month) + '</td><td>' + m.count + '</td><td>' + (m.billed_paise / 100).toFixed(2) + '</td><td>' + (m.paid_paise / 100).toFixed(2) + '</td></tr>';
                        });
                        html += '</tbody></table></div>';
                        $('#report-output').html(html);
                    } else if (type === 'job_tracking') {
                        var m = data.metrics || {};
                        var runs = data.runs || [];
                        var html = '<div class="crm-kpi-grid" style="margin-bottom:1rem;">' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Total Runs')) + '</div><div class="crm-kpi-value">' + (m.total_runs || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Completed')) + '</div><div class="crm-kpi-value">' + (m.completed_runs || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Failed')) + '</div><div class="crm-kpi-value">' + (m.failed_runs || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Alerts Sent')) + '</div><div class="crm-kpi-value">' + (m.alerts_sent || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Invoices Generated')) + '</div><div class="crm-kpi-value">' + (m.invoices_generated || 0) + '</div></div>' +
                            '</div>';
                        html += '<div class="crm-table-wrap"><table class="crm-table"><thead><tr><th>' + esc(t('Run #')) + '</th><th>' + esc(t('Job')) + '</th><th>' + esc(t('Status')) + '</th><th>' + esc(t('Processed')) + '</th><th>' + esc(t('Alerts')) + '</th><th>' + esc(t('Invoices')) + '</th><th>' + esc(t('Duration')) + '</th></tr></thead><tbody>';
                        if (!runs.length) html += '<tr><td colspan="7" class="crm-muted">' + esc(t('No background job runs recorded yet.')) + '</td></tr>';
                        $.each(runs, function (_i, r) {
                            html += '<tr><td>#' + r.id + '</td><td><code>' + esc(r.job_name) + '</code></td><td><span class="crm-badge">' + esc(String(r.status).toUpperCase()) + '</span></td><td>' + r.records_processed + '</td><td>' + r.alerts_sent + '</td><td>' + r.invoices_generated + '</td><td>' + (r.duration_ms !== null ? r.duration_ms + ' ms' : '—') + '</td></tr>';
                        });
                        html += '</tbody></table></div>';
                        $('#report-output').html(html);
                    } else {
                        var k = data.kpis || {};
                        $('#report-output').html('<div class="crm-kpi-grid">' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Total Leads')) + '</div><div class="crm-kpi-value">' + (k.total_leads || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Qualified')) + '</div><div class="crm-kpi-value">' + (k.qualified_leads || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Won Deals')) + '</div><div class="crm-kpi-value">' + (k.won_deals || 0) + '</div></div>' +
                            '<div class="crm-kpi-card"><div class="crm-kpi-label">' + esc(t('Conversion Rate')) + '</div><div class="crm-kpi-value">' + (k.conversion_rate || 0) + '%</div></div>' +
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
