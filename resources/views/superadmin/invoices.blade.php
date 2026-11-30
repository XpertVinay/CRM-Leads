@extends('layouts.crm')

@section('title', __('Platform Invoices') . ' — ' . __('Superadmin'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Platform Invoicing (Superadmin)') }}</h1>
            <p class="crm-muted" style="margin:0;">
                {{ __('Track all organization invoices, generate billing invoices, and dispatch overdue alerts across workspaces.') }}
            </p>
        </div>
        <div class="crm-toolbar">
            <a href="{{ route('superadmin.reports.index') }}" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Platform Reports') }}</a>
            <button type="button" id="sa-run-overdue-btn" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Run Overdue Alert Job') }}</button>
            <a href="{{ route('superadmin.invoices.export') }}" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Export CSV') }}</a>
            <button type="button" class="crm-btn crm-btn-primary crm-btn-sm" onclick="CrmUi.openModal('#sa-invoice-modal')">
                + {{ __('Issue Organization Invoice') }}
            </button>
        </div>
    </div>

    <div class="crm-kpi-grid">
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Total Billed') }}</div>
            <div class="crm-kpi-value" id="sa-kpi-billed">{{ number_format(($summary['kpis']['total_billed_paise'] ?? 0) / 100, 2) }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Paid Revenue') }}</div>
            <div class="crm-kpi-value" id="sa-kpi-paid">{{ number_format(($summary['kpis']['paid_paise'] ?? 0) / 100, 2) }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Outstanding') }}</div>
            <div class="crm-kpi-value" id="sa-kpi-outstanding">{{ number_format(($summary['kpis']['outstanding_paise'] ?? 0) / 100, 2) }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Overdue Count') }}</div>
            <div class="crm-kpi-value" id="sa-kpi-overdue">{{ $summary['kpis']['overdue_count'] ?? 0 }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Tax Collected') }}</div>
            <div class="crm-kpi-value" id="sa-kpi-tax">{{ number_format(($summary['kpis']['tax_collected_paise'] ?? 0) / 100, 2) }}</div>
        </div>
    </div>

    <div class="crm-card crm-mb-2">
        <form id="sa-inv-filter-form" class="crm-toolbar">
            <select name="organization_id" id="sa-org-filter" class="crm-select" style="max-width:220px;">
                <option value="">{{ __('All Organizations') }}</option>
                @foreach($organizations as $org)
                    <option value="{{ $org->id }}" {{ (string) $selectedOrgId === (string) $org->id ? 'selected' : '' }}>
                        {{ $org->name }}
                    </option>
                @endforeach
            </select>
            <select name="invoice_type" id="sa-type-filter" class="crm-select" style="max-width:150px;">
                <option value="">{{ __('All Types') }}</option>
                @foreach($types as $type)
                    <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                @endforeach
            </select>
            <select name="status" id="sa-status-filter" class="crm-select" style="max-width:150px;">
                <option value="">{{ __('All Statuses') }}</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}">{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <input type="search" name="search" id="sa-search" class="crm-input" style="max-width:220px;"
                placeholder="{{ __('Invoice # or buyer...') }}">
            <button type="submit" class="crm-btn crm-btn-primary crm-btn-sm">{{ __('Filter') }}</button>
        </form>
    </div>

    <div class="crm-card crm-mb-2">
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Invoice #') }}</th>
                        <th>{{ __('Organization') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Issue Date') }}</th>
                        <th>{{ __('Due Date') }}</th>
                        <th>{{ __('Total') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="sa-invoices-tbody">
                    <tr>
                        <td colspan="8" class="crm-muted">{{ __('Loading platform invoices...') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="sa-invoices-pagination"></div>
    </div>

    <div class="crm-card">
        <h2 class="crm-card-title">{{ __('Recent Platform Background Job Runs') }}</h2>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Job') }}</th>
                        <th>{{ __('Organization') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Processed') }}</th>
                        <th>{{ __('Alerts') }}</th>
                        <th>{{ __('Invoices') }}</th>
                        <th>{{ __('Finished At') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobRuns as $run)
                        <tr>
                            <td><code>{{ $run->job_name }}</code></td>
                            <td>{{ $run->organization?->name ?? __('All Organizations') }}</td>
                            <td><span class="crm-badge">{{ strtoupper($run->status) }}</span></td>
                            <td>{{ $run->records_processed }}</td>
                            <td>{{ $run->alerts_sent }}</td>
                            <td>{{ $run->invoices_generated }}</td>
                            <td>{{ $run->finished_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="crm-muted">{{ __('No background job runs recorded yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div id="sa-invoice-modal" class="crm-modal-backdrop">
        <div class="crm-modal">
            <div class="crm-between crm-mb-2">
                <h3>{{ __('Issue Organization Invoice') }}</h3>
                <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm" data-crm-modal-close>{{ __('Close') }}</button>
            </div>
            <div id="sa-invoice-errors"></div>
            <form id="sa-invoice-create-form">
                <div class="crm-form-row">
                    <div class="crm-field">
                        <label>{{ __('Organization') }}</label>
                        <select name="organization_id" required>
                            @foreach($organizations as $org)
                                <option value="{{ $org->id }}">{{ $org->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Status') }}</label>
                        <select name="status">
                            <option value="issued">{{ __('Issued') }}</option>
                            <option value="paid">{{ __('Paid') }}</option>
                            <option value="draft">{{ __('Draft') }}</option>
                        </select>
                    </div>
                </div>
                <div class="crm-form-row">
                    <div class="crm-field">
                        <label>{{ __('Description') }}</label>
                        <input type="text" name="line_items[0][description]" value="Platform Subscription & Support" required>
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Amount (INR)') }}</label>
                        <input type="number" name="line_items[0][unit_price]" step="0.01" min="0" value="1999" required>
                    </div>
                </div>
                <div class="crm-form-row">
                    <div class="crm-field">
                        <label>{{ __('Tax %') }}</label>
                        <input type="number" name="tax_rate_percent" step="0.01" min="0" max="100" value="0">
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Due Date') }}</label>
                        <input type="date" name="due_date" value="{{ now()->addDays(7)->toDateString() }}">
                    </div>
                </div>
                <div class="crm-field">
                    <label>{{ __('Notes') }}</label>
                    <textarea name="notes" rows="2"></textarea>
                </div>
                <button type="submit" class="crm-btn crm-btn-primary">{{ __('Issue Invoice') }}</button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            function money(paise, currency) {
                var val = (Number(paise || 0) / 100).toFixed(2);
                var sym = currency === 'INR' ? '₹' : (currency === 'USD' ? '$' : (currency ? currency + ' ' : ''));
                return sym + val;
            }

            var saInvPage = 1;
            var saInvPerPage = 25;

            function loadPlatformInvoices(page, perPage) {
                if (page) saInvPage = page;
                if (perPage) saInvPerPage = perPage;
                $.get('/ajax/superadmin/invoices', {
                    organization_id: $('#sa-org-filter').val(),
                    invoice_type: $('#sa-type-filter').val(),
                    status: $('#sa-status-filter').val(),
                    search: $('#sa-search').val(),
                    page: saInvPage,
                    per_page: saInvPerPage
                }, function (resp) {
                    var rows = resp.data || [];
                    var k = (resp.summary && resp.summary.kpis) ? resp.summary.kpis : {};
                    $('#sa-kpi-billed').text((Number(k.total_billed_paise || 0) / 100).toFixed(2));
                    $('#sa-kpi-paid').text((Number(k.paid_paise || 0) / 100).toFixed(2));
                    $('#sa-kpi-outstanding').text((Number(k.outstanding_paise || 0) / 100).toFixed(2));
                    $('#sa-kpi-overdue').text(k.overdue_count || 0);
                    $('#sa-kpi-tax').text((Number(k.tax_collected_paise || 0) / 100).toFixed(2));

                    if (!rows.length) {
                        $('#sa-invoices-tbody').html('<tr><td colspan="8" class="crm-muted">' + CRM.escapeHtml(CRM.t('No invoices found.')) + '</td></tr>');
                        CRM.renderPagination('#sa-invoices-pagination', null);
                        return;
                    }

                    var html = rows.map(function (inv) {
                        var orgName = inv.organization ? inv.organization.name : (CRM.t('Org') + ' #' + inv.organization_id);
                        var actions = '<a href="/superadmin/invoices/' + inv.id + '" class="crm-btn crm-btn-secondary crm-btn-sm" style="margin-right:0.25rem;">' + CRM.escapeHtml(CRM.t('View')) + '</a>';
                        if (inv.status !== 'paid' && inv.status !== 'void') {
                            actions += '<button type="button" class="crm-btn crm-btn-primary crm-btn-sm sa-mark-paid" data-id="' + inv.id + '" style="margin-right:0.25rem;">' + CRM.escapeHtml(CRM.t('Mark Paid')) + '</button>';
                        }
                        if (inv.status !== 'void') {
                            actions += '<button type="button" class="crm-btn crm-btn-secondary crm-btn-sm sa-notify" data-id="' + inv.id + '">' + CRM.escapeHtml(CRM.t('Notify')) + '</button>';
                        }
                        return '<tr>' +
                            '<td><a href="/superadmin/invoices/' + inv.id + '"><strong>' + CRM.escapeHtml(inv.invoice_number) + '</strong></a></td>' +
                            '<td>' + CRM.escapeHtml(orgName) + '</td>' +
                            '<td>' + CRM.escapeHtml(inv.invoice_type) + '</td>' +
                            '<td>' + CRM.escapeHtml((inv.issue_date || '').slice(0, 10)) + '</td>' +
                            '<td>' + CRM.escapeHtml((inv.due_date || '').slice(0, 10) || '—') + '</td>' +
                            '<td><strong>' + CRM.escapeHtml(money(inv.total_paise, inv.currency)) + '</strong></td>' +
                            '<td><span class="crm-badge">' + CRM.escapeHtml(String(inv.status || '').toUpperCase()) + '</span></td>' +
                            '<td style="white-space:nowrap;">' + actions + '</td>' +
                            '</tr>';
                    }).join('');
                    $('#sa-invoices-tbody').html(html);
                    CRM.renderPagination('#sa-invoices-pagination', resp.meta, function (nextPage, nextPerPage) {
                        loadPlatformInvoices(nextPage, nextPerPage);
                    });
                });
            }

            $('#sa-inv-filter-form').on('submit', function (e) {
                e.preventDefault();
                loadPlatformInvoices();
            });

            $('#sa-invoice-create-form').on('submit', function (e) {
                e.preventDefault();
                $.post('/ajax/superadmin/invoices', $(this).serialize())
                    .done(function () {
                        CrmUi.closeModal('#sa-invoice-modal');
                        CrmUi.flash(CRM.t('Organization invoice issued and notification sent.'));
                        loadPlatformInvoices();
                    })
                    .fail(function (xhr) {
                        CrmUi.renderErrors($('#sa-invoice-errors'), xhr);
                    });
            });

            $('#sa-run-overdue-btn').on('click', function () {
                $.post('/ajax/superadmin/invoices/alerts/run', {
                    organization_id: $('#sa-org-filter').val()
                }).done(function (resp) {
                    CrmUi.flash(resp.message || CRM.t('Global overdue invoice alerts queued.'));
                    setTimeout(loadPlatformInvoices, 400);
                });
            });

            $(document).on('click', '.sa-mark-paid', function () {
                var id = $(this).data('id');
                $.ajax({ url: '/ajax/superadmin/invoices/' + id + '/mark-paid', method: 'PATCH' })
                    .done(function () {
                        CrmUi.flash(CRM.t('Invoice marked as paid.'));
                        loadPlatformInvoices();
                    });
            });

            $(document).on('click', '.sa-notify', function () {
                var id = $(this).data('id');
                $.post('/ajax/superadmin/invoices/' + id + '/notify').done(function (resp) {
                    CrmUi.flash(resp.message || CRM.t('Notification sent.'));
                });
            });

            loadPlatformInvoices();
        });
    </script>
@endpush
