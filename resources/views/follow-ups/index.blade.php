@extends('layouts.crm')

@section('title', __('Follow-ups') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Follow-ups') }}</h1>
            <p class="crm-muted">{{ __("Manage overdue, today's, and upcoming lead follow-ups and background alert jobs.") }}</p>
        </div>
        <div class="crm-toolbar">
            <button type="button" id="fu-run-alerts-btn" class="crm-btn crm-btn-secondary">{{ __('Run Alert Job Now') }}</button>
            <button type="button" class="crm-btn crm-btn-primary" onclick="CrmUi.openModal('#followup-modal')">+ {{ __('Schedule Follow-up') }}</button>
        </div>
    </div>

    <div class="crm-kpi-grid">
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Overdue') }}</div>
            <div class="crm-kpi-value" id="fu-count-overdue">0</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Due Today') }}</div>
            <div class="crm-kpi-value" id="fu-count-today">0</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Upcoming') }}</div>
            <div class="crm-kpi-value" id="fu-count-upcoming">0</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Alerts Sent') }}</div>
            <div class="crm-kpi-value" id="fu-count-alerted">0</div>
        </div>
    </div>

    <div class="crm-card crm-mb-2">
        <div class="crm-toolbar">
            <button type="button" class="crm-btn crm-btn-primary crm-btn-sm fu-bucket" data-bucket="">{{ __('All') }}</button>
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm fu-bucket"
                data-bucket="overdue">{{ __('Overdue') }}</button>
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm fu-bucket" data-bucket="today">{{ __('Today') }}</button>
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm fu-bucket"
                data-bucket="upcoming">{{ __('Upcoming') }}</button>
        </div>
    </div>

    <div class="crm-card crm-mb-2">
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Lead') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Due At') }}</th>
                        <th>{{ __('Assigned To') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Alert Tracking') }}</th>
                        <th>{{ __('Notes') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="followups-tbody">
                    <tr>
                        <td colspan="8" class="crm-muted">{{ __('Loading follow-ups...') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="followups-pagination"></div>
    </div>

    <div class="crm-card">
        <h2 class="crm-card-title">{{ __('Background Follow-up Alert Job Runs') }}</h2>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Run #') }}</th>
                        <th>{{ __('Job') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Processed') }}</th>
                        <th>{{ __('Alerts Sent') }}</th>
                        <th>{{ __('Duration') }}</th>
                        <th>{{ __('Finished At') }}</th>
                    </tr>
                </thead>
                <tbody id="fu-jobs-tbody">
                    <tr>
                        <td colspan="7" class="crm-muted">{{ __('Loading background job runs...') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div id="followup-modal" class="crm-modal-backdrop">
        <div class="crm-modal">
            <div class="crm-between crm-mb-2">
                <h3>{{ __('Schedule Follow-up') }}</h3>
                <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm" data-crm-modal-close>{{ __('Close') }}</button>
            </div>
            <div id="followup-form-errors"></div>
            <form id="followup-create-form">
                <div class="crm-field">
                    <label>{{ __('Lead') }}</label>
                    <select name="lead_id" required>
                        @foreach($leads as $lead)
                            <option value="{{ $lead->id }}">{{ $lead->lead_reference }} — {{ $lead->fullName() }}
                                ({{ $lead->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="crm-form-row">
                    <div class="crm-field">
                        <label>{{ __('Type') }}</label>
                        <select name="type">
                            @foreach($types as $t)
                                <option value="{{ $t }}">{{ __(ucfirst($t)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="crm-field">
                        <label>{{ __('Assigned Employee') }}</label>
                        <select name="assigned_user_id">
                            @foreach($members as $m)
                                <option value="{{ $m->id }}">{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="crm-field"><label>{{ __('Due Date & Time') }}</label><input type="datetime-local" name="due_at"
                        required></div>
                <div class="crm-field"><label>{{ __('Notes') }}</label><textarea name="notes" rows="2"></textarea></div>
                <button type="submit" class="crm-btn crm-btn-primary">{{ __('Save Follow-up') }}</button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            var activeBucket = '';
            var fuPage = 1;
            var fuPerPage = 25;

            function loadFollowUps(page, perPage) {
                if (page) fuPage = page;
                if (perPage) fuPerPage = perPage;
                $.get('/ajax/follow-ups', { bucket: activeBucket, page: fuPage, per_page: fuPerPage }, function (resp) {
                    var summary = resp.summary || {};
                    $('#fu-count-overdue').text(summary.overdue || 0);
                    $('#fu-count-today').text(summary.today || 0);
                    $('#fu-count-upcoming').text(summary.upcoming || 0);
                    $('#fu-count-alerted').text(summary.alerted || 0);

                    var rows = resp.data || [];
                    if (!rows.length) {
                        $('#followups-tbody').html('<tr><td colspan="8" class="crm-muted">' + CRM.escapeHtml(CRM.t('No follow-ups found.')) + '</td></tr>');
                        CRM.renderPagination('#followups-pagination', null);
                        return;
                    }
                    var html = rows.map(function (f) {
                        var leadName = f.lead ? ((f.lead.lead_reference ? '[' + f.lead.lead_reference + '] ' : '') + f.lead.first_name) : CRM.t('Lead') + ' #' + f.lead_id;
                        var rawPhone = f.lead && f.lead.phone ? String(f.lead.phone) : '';
                        var digitsPhone = rawPhone.replace(/[^\d]/g, '');
                        var quickContact = '';
                        if (rawPhone) {
                            quickContact += '<a href="tel:' + CRM.escapeHtml(rawPhone) + '" class="crm-btn crm-btn-secondary crm-btn-sm" style="margin-right:0.25rem;">' + CRM.escapeHtml(CRM.t('Call')) + '</a>';
                        }
                        if (digitsPhone) {
                            quickContact += '<a href="https://wa.me/' + encodeURIComponent(digitsPhone) + '" target="_blank" rel="noopener" class="crm-btn crm-btn-secondary crm-btn-sm" style="margin-right:0.25rem;">WhatsApp</a>';
                        }
                        var owner = f.assigned_user ? f.assigned_user.name : CRM.t('Unassigned');
                        var alertBadge = f.overdue_alert_sent_at
                            ? '<span class="crm-badge">' + CRM.escapeHtml(CRM.t('Overdue Alerted')) + ' (' + (f.alert_count || 1) + ')</span>'
                            : (f.due_alert_sent_at
                                ? '<span class="crm-badge">' + CRM.escapeHtml(CRM.t('Due Alerted')) + ' (' + (f.alert_count || 1) + ')</span>'
                                : (f.alert_count > 0
                                    ? '<span class="crm-badge">' + CRM.escapeHtml(CRM.t('Alerted')) + ' (' + f.alert_count + ')</span>'
                                    : '<span class="crm-muted">' + CRM.escapeHtml(CRM.t('Not yet alerted')) + '</span>'));
                        var actionBtn = f.status === 'pending'
                            ? '<button type="button" class="crm-btn crm-btn-secondary crm-btn-sm fu-send-alert" data-id="' + f.id + '" style="margin-right:0.25rem;">' + CRM.escapeHtml(CRM.t('Send Alert')) + '</button>' +
                              '<button type="button" class="crm-btn crm-btn-primary crm-btn-sm fu-complete" data-id="' + f.id + '">' + CRM.escapeHtml(CRM.t('Mark Complete')) + '</button>'
                            : '';
                        return '<tr>' +
                            '<td><a href="/leads/' + encodeURIComponent(f.lead_id) + '">' + CRM.escapeHtml(leadName) + '</a></td>' +
                            '<td>' + CRM.escapeHtml(f.type) + '</td>' +
                            '<td>' + CRM.escapeHtml(new Date(f.due_at).toLocaleString('en-IN')) + '</td>' +
                            '<td>' + CRM.escapeHtml(owner) + '</td>' +
                            '<td><span class="crm-badge">' + CRM.escapeHtml(f.status) + '</span></td>' +
                            '<td>' + alertBadge + '</td>' +
                            '<td>' + CRM.escapeHtml(f.notes || '') + '</td>' +
                            '<td style="white-space:nowrap;">' + quickContact + actionBtn + '</td>' +
                            '</tr>';
                    }).join('');
                    $('#followups-tbody').html(html);
                    CRM.renderPagination('#followups-pagination', resp.meta, function (nextPage, nextPerPage) {
                        loadFollowUps(nextPage, nextPerPage);
                    });
                });
            }

            function loadJobRuns() {
                $.get('/ajax/follow-ups/job-runs', function (resp) {
                    var runs = resp.data || [];
                    if (!runs.length) {
                        $('#fu-jobs-tbody').html('<tr><td colspan="7" class="crm-muted">' + CRM.escapeHtml(CRM.t('No follow-up alert jobs run yet.')) + '</td></tr>');
                        return;
                    }
                    $('#fu-jobs-tbody').html(runs.map(function (r) {
                        return '<tr><td>#' + r.id + '</td><td><code>' + CRM.escapeHtml(r.job_name) + '</code></td><td><span class="crm-badge">' + CRM.escapeHtml(String(r.status).toUpperCase()) + '</span></td><td>' + r.records_processed + '</td><td>' + r.alerts_sent + '</td><td>' + (r.duration_ms !== null ? r.duration_ms + ' ms' : '—') + '</td><td>' + CRM.escapeHtml(r.finished_at || '—') + '</td></tr>';
                    }).join(''));
                });
            }

            $('.fu-bucket').on('click', function () {
                activeBucket = $(this).data('bucket');
                $('.fu-bucket').removeClass('crm-btn-primary').addClass('crm-btn-secondary');
                $(this).removeClass('crm-btn-secondary').addClass('crm-btn-primary');
                loadFollowUps();
            });

            $('#followup-create-form').on('submit', function (e) {
                e.preventDefault();
                $.post('/ajax/follow-ups', $(this).serialize())
                    .done(function () {
                        CrmUi.closeModal('#followup-modal');
                        $('#followup-create-form')[0].reset();
                        CrmUi.flash(CRM.t('Follow-up scheduled.'));
                        loadFollowUps();
                    })
                    .fail(function (xhr) {
                        CrmUi.renderErrors($('#followup-form-errors'), xhr);
                    });
            });

            $('#fu-run-alerts-btn').on('click', function () {
                $.post('/ajax/follow-ups/alerts/run').done(function (resp) {
                    CrmUi.flash(resp.message || window.CRM.t('Follow-up alert background job dispatched.'));
                    setTimeout(function () {
                        loadFollowUps();
                        loadJobRuns();
                    }, 400);
                });
            });

            $(document).on('click', '.fu-send-alert', function () {
                var id = $(this).data('id');
                $.post('/ajax/follow-ups/' + id + '/alert').done(function (resp) {
                    CrmUi.flash(resp.message || window.CRM.t('Follow-up reminder job queued.'));
                    setTimeout(function () {
                        loadFollowUps();
                        loadJobRuns();
                    }, 400);
                });
            });

            $(document).on('click', '.fu-complete', function () {
                var id = $(this).data('id');
                $.ajax({
                    url: '/ajax/follow-ups/' + id,
                    method: 'PATCH',
                    data: { status: 'completed', outcome: 'Completed' }
                }).done(function () {
                    CrmUi.flash(window.CRM.t('Follow-up marked completed.'));
                    loadFollowUps();
                });
            });

            loadFollowUps();
            loadJobRuns();
        });
    </script>
@endpush