@extends('layouts.crm')

@section('title', __('Invoices') . ' — ' . $organization->name)

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Invoices & Billing Tracking') }}</h1>
            <p class="crm-muted" style="margin:0;">
                {{ __('Manage subscription and client invoices, track payments, and monitor overdue alert jobs for :org.', ['org' => $organization->name]) }}
            </p>
        </div>
        <div class="crm-toolbar">
            <button type="button" id="inv-run-overdue-btn" class="crm-btn crm-btn-secondary crm-btn-sm">
                <span class="material-symbols-outlined" style="font-size:16px;">notifications_active</span>
                <span>{{ __('Run Overdue Alert Job') }}</span>
            </button>
            @if($subscriptions->isNotEmpty())
                <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm" onclick="CrmUi.openModal('#invoice-sub-modal')">
                    {{ __('Generate from Subscription') }}
                </button>
            @endif
            <a href="{{ route('invoices.export') }}" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Export CSV') }}</a>
            <button type="button" class="crm-btn crm-btn-primary crm-btn-sm" onclick="CrmUi.openModal('#invoice-create-modal')">
                + {{ __('New Invoice') }}
            </button>
        </div>
    </div>

    <div class="crm-kpi-grid" id="inv-kpis">
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Total Billed') }}</div>
            <div class="crm-kpi-value" id="kpi-total-billed">{{ number_format(($summary['kpis']['total_billed_paise'] ?? 0) / 100, 2) }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Paid') }}</div>
            <div class="crm-kpi-value" id="kpi-paid">{{ number_format(($summary['kpis']['paid_paise'] ?? 0) / 100, 2) }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Outstanding') }}</div>
            <div class="crm-kpi-value" id="kpi-outstanding">{{ number_format(($summary['kpis']['outstanding_paise'] ?? 0) / 100, 2) }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Overdue Invoices') }}</div>
            <div class="crm-kpi-value" id="kpi-overdue-count">{{ $summary['kpis']['overdue_count'] ?? 0 }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Tax Collected') }}</div>
            <div class="crm-kpi-value" id="kpi-tax">{{ number_format(($summary['kpis']['tax_collected_paise'] ?? 0) / 100, 2) }}</div>
        </div>
    </div>

    <div class="crm-card crm-mb-2">
        <form id="inv-filter-form" class="crm-toolbar">
            <input type="search" name="search" id="inv-search" class="crm-input" style="max-width:240px;"
                placeholder="{{ __('Search invoice # or buyer...') }}">
            <select name="invoice_type" id="inv-type-filter" class="crm-select" style="max-width:160px;">
                <option value="">{{ __('All Types') }}</option>
                @foreach($types as $type)
                    <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                @endforeach
            </select>
            <select name="status" id="inv-status-filter" class="crm-select" style="max-width:160px;">
                <option value="">{{ __('All Statuses') }}</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}">{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <button type="submit" class="crm-btn crm-btn-primary crm-btn-sm">{{ __('Filter') }}</button>
            <button type="button" id="inv-reset-filter" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Reset') }}</button>
        </form>
    </div>

    <div class="crm-card crm-mb-2">
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Invoice #') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Buyer') }}</th>
                        <th>{{ __('Issue Date') }}</th>
                        <th>{{ __('Due Date') }}</th>
                        <th>{{ __('Total') }}</th>
                        <th>{{ __('Tax') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="invoices-tbody">
                    <tr>
                        <td colspan="9" class="crm-muted">{{ __('Loading invoices...') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="invoices-pagination"></div>
    </div>

    <div class="crm-card">
        <div class="crm-between crm-mb-2">
            <h2 class="crm-card-title" style="margin:0;">{{ __('Recent Background Job Runs') }}</h2>
            <span class="crm-muted" style="font-size:0.8rem;">{{ __('Follow-up alerts, invoice generation & overdue checks') }}</span>
        </div>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Job') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Processed') }}</th>
                        <th>{{ __('Alerts') }}</th>
                        <th>{{ __('Invoices') }}</th>
                        <th>{{ __('Duration') }}</th>
                        <th>{{ __('Finished At') }}</th>
                    </tr>
                </thead>
                <tbody id="inv-jobs-tbody">
                    @forelse($jobRuns as $run)
                        <tr>
                            <td><code>{{ $run->job_name }}</code></td>
                            <td><span class="crm-badge">{{ strtoupper($run->status) }}</span></td>
                            <td>{{ $run->records_processed }}</td>
                            <td>{{ $run->alerts_sent }}</td>
                            <td>{{ $run->invoices_generated }}</td>
                            <td>{{ $run->duration_ms !== null ? $run->duration_ms . ' ms' : '—' }}</td>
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

    <div id="invoice-create-modal" class="crm-modal-backdrop">
        <div class="crm-modal">
            <div class="crm-between crm-mb-2">
                <h3>{{ __('Create Invoice') }}</h3>
                <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm" data-crm-modal-close>{{ __('Close') }}</button>
            </div>
            <div id="invoice-form-errors"></div>
            <form id="invoice-create-form">
                <div class="crm-form-row">
                    <div class="crm-field">
                        <label>{{ __('Invoice Type') }}</label>
                        <select name="invoice_type">
                            <option value="client">{{ __('Client / Deal Invoice') }}</option>
                            <option value="subscription">{{ __('Subscription Invoice') }}</option>
                        </select>
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Initial Status') }}</label>
                        <select name="status">
                            <option value="issued">{{ __('Issued') }}</option>
                            <option value="draft">{{ __('Draft') }}</option>
                            <option value="paid">{{ __('Paid') }}</option>
                        </select>
                    </div>
                </div>
                <div class="crm-form-row">
                    <div class="crm-field">
                        <label>{{ __('Deal (Optional)') }}</label>
                        <select name="deal_id">
                            <option value="">{{ __('None') }}</option>
                            @foreach($deals as $deal)
                                <option value="{{ $deal->id }}">{{ $deal->title }} ({{ $deal->currency }} {{ $deal->amount }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Contact (Optional)') }}</label>
                        <select name="contact_id">
                            <option value="">{{ __('None') }}</option>
                            @foreach($contacts as $contact)
                                <option value="{{ $contact->id }}">{{ $contact->fullName() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="crm-form-row">
                    <div class="crm-field">
                        <label>{{ __('Buyer Name') }}</label>
                        <input type="text" name="buyer_name" placeholder="{{ __('Client or company name') }}">
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Buyer Email') }}</label>
                        <input type="email" name="buyer_email" placeholder="billing@client.com">
                    </div>
                </div>
                <div class="crm-form-row">
                    <div class="crm-field">
                        <label>{{ __('Line Item Description') }}</label>
                        <input type="text" name="line_items[0][description]" value="CRM Implementation & Services" required>
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Qty') }}</label>
                        <input type="number" name="line_items[0][quantity]" value="1" min="1" required>
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Unit Price (:cur)', ['cur' => $organization->currency ?: 'INR']) }}</label>
                        <input type="number" name="line_items[0][unit_price]" step="0.01" min="0" value="1000" required>
                    </div>
                </div>
                <div class="crm-form-row">
                    <div class="crm-field">
                        <label>{{ __('Discount') }}</label>
                        <input type="number" name="discount" step="0.01" min="0" value="0">
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Tax % (e.g. GST 18)') }}</label>
                        <input type="number" name="tax_rate_percent" step="0.01" min="0" max="100" value="18">
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Due Date') }}</label>
                        <input type="date" name="due_date" value="{{ now()->addDays(14)->toDateString() }}">
                    </div>
                </div>
                <div class="crm-field">
                    <label>{{ __('Notes') }}</label>
                    <textarea name="notes" rows="2"></textarea>
                </div>
                <button type="submit" class="crm-btn crm-btn-primary">{{ __('Save Invoice') }}</button>
            </form>
        </div>
    </div>

    @if($subscriptions->isNotEmpty())
        <div id="invoice-sub-modal" class="crm-modal-backdrop">
            <div class="crm-modal">
                <div class="crm-between crm-mb-2">
                    <h3>{{ __('Generate Subscription Invoice (Background Job)') }}</h3>
                    <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm" data-crm-modal-close>{{ __('Close') }}</button>
                </div>
                <div id="invoice-sub-errors"></div>
                <form id="invoice-sub-form">
                    <div class="crm-field">
                        <label>{{ __('Subscription') }}</label>
                        <select name="subscription_id" required>
                            @foreach($subscriptions as $sub)
                                <option value="{{ $sub->id }}">
                                    #{{ $sub->id }} — {{ $sub->plan?->name ?? 'Plan' }} ({{ strtoupper($sub->status) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Invoice Status') }}</label>
                        <select name="status">
                            <option value="paid">{{ __('Paid') }}</option>
                            <option value="issued">{{ __('Issued') }}</option>
                        </select>
                    </div>
                    <button type="submit" class="crm-btn crm-btn-primary">{{ __('Queue Invoice Generation Job') }}</button>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        $(function () {
            function money(paise, currency) {
                var val = (Number(paise || 0) / 100).toFixed(2);
                var sym = currency === 'INR' ? '₹' : (currency === 'USD' ? '$' : (currency ? currency + ' ' : ''));
                return sym + val;
            }

            var invPage = 1;
            var invPerPage = 25;

            function loadInvoices(page, perPage) {
                if (page) invPage = page;
                if (perPage) invPerPage = perPage;
                $.get('/ajax/invoices', {
                    search: $('#inv-search').val(),
                    invoice_type: $('#inv-type-filter').val(),
                    status: $('#inv-status-filter').val(),
                    page: invPage,
                    per_page: invPerPage
                }, function (resp) {
                    var rows = resp.data || [];
                    var k = (resp.summary && resp.summary.kpis) ? resp.summary.kpis : {};
                    $('#kpi-total-billed').text((Number(k.total_billed_paise || 0) / 100).toFixed(2));
                    $('#kpi-paid').text((Number(k.paid_paise || 0) / 100).toFixed(2));
                    $('#kpi-outstanding').text((Number(k.outstanding_paise || 0) / 100).toFixed(2));
                    $('#kpi-overdue-count').text(k.overdue_count || 0);
                    $('#kpi-tax').text((Number(k.tax_collected_paise || 0) / 100).toFixed(2));

                    if (!rows.length) {
                        $('#invoices-tbody').html('<tr><td colspan="9" class="crm-muted">' + CRM.escapeHtml(CRM.t('No invoices found.')) + '</td></tr>');
                        CRM.renderPagination('#invoices-pagination', null);
                        return;
                    }

                    var html = rows.map(function (inv) {
                        var actions = '<a href="/invoices/' + inv.id + '" class="crm-btn crm-btn-secondary crm-btn-sm" style="margin-right:0.25rem;">' + CRM.escapeHtml(CRM.t('View')) + '</a>';
                        if (inv.status !== 'paid' && inv.status !== 'void') {
                            actions += '<button type="button" class="crm-btn crm-btn-primary crm-btn-sm inv-mark-paid" data-id="' + inv.id + '" style="margin-right:0.25rem;">' + CRM.escapeHtml(CRM.t('Mark Paid')) + '</button>';
                        }
                        if (inv.status !== 'void') {
                            actions += '<button type="button" class="crm-btn crm-btn-secondary crm-btn-sm inv-notify" data-id="' + inv.id + '">' + CRM.escapeHtml(CRM.t('Notify')) + '</button>';
                        }
                        return '<tr>' +
                            '<td><a href="/invoices/' + inv.id + '"><strong>' + CRM.escapeHtml(inv.invoice_number) + '</strong></a></td>' +
                            '<td>' + CRM.escapeHtml(inv.invoice_type) + '</td>' +
                            '<td>' + CRM.escapeHtml(inv.buyer_name || '') + '</td>' +
                            '<td>' + CRM.escapeHtml((inv.issue_date || '').slice(0, 10)) + '</td>' +
                            '<td>' + CRM.escapeHtml((inv.due_date || '').slice(0, 10) || '—') + '</td>' +
                            '<td><strong>' + CRM.escapeHtml(money(inv.total_paise, inv.currency)) + '</strong></td>' +
                            '<td>' + CRM.escapeHtml(money(inv.tax_amount_paise, inv.currency)) + '</td>' +
                            '<td><span class="crm-badge">' + CRM.escapeHtml(String(inv.status || '').toUpperCase()) + '</span></td>' +
                            '<td style="white-space:nowrap;">' + actions + '</td>' +
                            '</tr>';
                    }).join('');
                    $('#invoices-tbody').html(html);
                    CRM.renderPagination('#invoices-pagination', resp.meta, function (nextPage, nextPerPage) {
                        loadInvoices(nextPage, nextPerPage);
                    });
                });
            }

            $('#inv-filter-form').on('submit', function (e) {
                e.preventDefault();
                loadInvoices();
            });

            $('#inv-reset-filter').on('click', function () {
                $('#inv-filter-form')[0].reset();
                loadInvoices();
            });

            $('#invoice-create-form').on('submit', function (e) {
                e.preventDefault();
                $.post('/ajax/invoices', $(this).serialize())
                    .done(function () {
                        CrmUi.closeModal('#invoice-create-modal');
                        $('#invoice-create-form')[0].reset();
                        CrmUi.flash(CRM.t('Invoice created and notification queued.'));
                        loadInvoices();
                    })
                    .fail(function (xhr) {
                        CrmUi.renderErrors($('#invoice-form-errors'), xhr);
                    });
            });

            $('#invoice-sub-form').on('submit', function (e) {
                e.preventDefault();
                $.post('/ajax/invoices/from-subscription', $(this).serialize())
                    .done(function (resp) {
                        CrmUi.closeModal('#invoice-sub-modal');
                        CrmUi.flash(resp.message || CRM.t('Subscription invoice generation queued.'));
                        setTimeout(loadInvoices, 400);
                    })
                    .fail(function (xhr) {
                        CrmUi.renderErrors($('#invoice-sub-errors'), xhr);
                    });
            });

            $('#inv-run-overdue-btn').on('click', function () {
                $.post('/ajax/invoices/alerts/run')
                    .done(function (resp) {
                        CrmUi.flash(resp.message || CRM.t('Overdue invoice alerts job queued.'));
                        setTimeout(loadInvoices, 400);
                    })
                    .fail(function (xhr) {
                        CrmUi.renderErrors(null, xhr);
                    });
            });

            $(document).on('click', '.inv-mark-paid', function () {
                var id = $(this).data('id');
                $.ajax({
                    url: '/ajax/invoices/' + id + '/mark-paid',
                    method: 'PATCH'
                }).done(function () {
                    CrmUi.flash(CRM.t('Invoice marked as paid.'));
                    loadInvoices();
                });
            });

            $(document).on('click', '.inv-notify', function () {
                var id = $(this).data('id');
                $.post('/ajax/invoices/' + id + '/notify').done(function (resp) {
                    CrmUi.flash(resp.message || CRM.t('Notification sent.'));
                });
            });

            loadInvoices();
        });
    </script>
@endpush
