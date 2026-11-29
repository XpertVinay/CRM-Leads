@extends('layouts.crm')

@section('title', __('Audit Logs') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
    <div class="crm-page-header">
        <h1>{{ __('Audit Logs') }}</h1>
        @if(auth()->user()?->isSuperadmin())
            <button type="button" class="crm-btn crm-btn-primary" onclick="CRM.openAuditLogModal()">+ {{ __('New Audit Log') }}</button>
        @endif
    </div>

    <div class="crm-card">
        <div class="crm-table-wrap">
            <table class="crm-table" id="audit-logs-table">
                <thead>
                    <tr>
                        <th>{{ __('Timestamp') }}</th>
                        <th>{{ __('User') }}</th>
                        <th>{{ __('Action') }}</th>
                        <th>{{ __('Target') }}</th>
                        <th>{{ __('IP Address') }}</th>
                    </tr>
                </thead>
                <tbody id="audit-logs-tbody"></tbody>
            </table>
        </div>
    </div>

    @if(auth()->user()?->isSuperadmin())
        <div id="audit-log-modal" class="crm-modal-backdrop">
            <div class="crm-modal">
                <div class="crm-modal-header">
                    <h2 id="audit-log-modal-title">{{ __('New Audit Log') }}</h2>
                    <button type="button" class="crm-modal-close" onclick="CRM.closeModal('audit-log-modal')">&times;</button>
                </div>
                <form id="audit-log-form" onsubmit="return CRM.submitAuditLog(event)">
                    <input type="hidden" id="audit-log-id" name="id">
                    <div class="crm-form-group">
                        <label class="crm-label" for="audit-log-action">{{ __('Action') }} *</label>
                        <input type="text" id="audit-log-action" name="action" required class="crm-input" placeholder="manual_review">
                    </div>
                    <div class="crm-form-row">
                        <div class="crm-form-group">
                            <label class="crm-label" for="audit-log-type">{{ __('Target Type') }}</label>
                            <input type="text" id="audit-log-type" name="auditable_type" class="crm-input" placeholder="Contact">
                        </div>
                        <div class="crm-form-group">
                            <label class="crm-label" for="audit-log-target-id">{{ __('Target ID') }}</label>
                            <input type="number" id="audit-log-target-id" name="auditable_id" class="crm-input">
                        </div>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="audit-log-ip">{{ __('IP Address') }}</label>
                        <input type="text" id="audit-log-ip" name="ip_address" class="crm-input" placeholder="127.0.0.1">
                    </div>
                    <div class="crm-modal-footer">
                        <button type="button" class="crm-btn crm-btn-secondary"
                            onclick="CRM.closeModal('audit-log-modal')">{{ __('Cancel') }}</button>
                        <button type="submit" class="crm-btn crm-btn-primary">{{ __('Save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @push('scripts')
        <script>
            CRM.isSuperadmin = {{ auth()->user()?->isSuperadmin() ? 'true' : 'false' }};
            CRM.loadAuditLogs = function () {
                $.get('{{ route("ajax.audit-logs.index") }}', function (resp) {
                    var tbody = $('#audit-logs-tbody');
                    tbody.empty();
                    var esc = CRM.escapeHtml;
                    (resp.data || []).forEach(function (log) {
                        var $row = $('<tr></tr>');
                        $row.append('<td>' + esc(new Date(log.created_at).toLocaleString()) + '</td>');
                        $row.append('<td>' + esc(log.user ? log.user.name : window.CRM.t('System')) + '</td>');
                        $row.append('<td><span class="crm-badge">' + esc(log.action) + '</span></td>');
                        $row.append('<td>' + esc(log.auditable_type ? log.auditable_type + ' #' + log.auditable_id : '—') + '</td>');
                        $row.append('<td>' + esc(log.ip_address || '—') + '</td>');
                        tbody.append($row);
                    });
                });
            };

            CRM.openAuditLogModal = function () {
                document.getElementById('audit-log-id').value = '';
                document.getElementById('audit-log-modal-title').textContent = window.CRM.t('New Audit Log');
                document.getElementById('audit-log-action').value = '';
                document.getElementById('audit-log-type').value = '';
                document.getElementById('audit-log-target-id').value = '';
                document.getElementById('audit-log-ip').value = '';
                CRM.modal('audit-log-modal');
            };

            CRM.submitAuditLog = function (e) {
                e.preventDefault();
                var targetId = document.getElementById('audit-log-target-id').value;
                $.ajax({
                    url: '{{ route("ajax.audit-logs.store") }}',
                    method: 'POST',
                    data: JSON.stringify({
                        action: document.getElementById('audit-log-action').value,
                        auditable_type: document.getElementById('audit-log-type').value || null,
                        auditable_id: targetId ? parseInt(targetId) : null,
                        ip_address: document.getElementById('audit-log-ip').value || null
                    }),
                    contentType: 'application/json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') },
                    success: function () {
                        CRM.closeModal('audit-log-modal');
                        CRM.flash(window.CRM.t('Audit log saved.'), 'success');
                        CRM.loadAuditLogs();
                    },
                    error: function (xhr) { CRM.flash(xhr.responseJSON?.message || window.CRM.t('Error saving audit log.'), 'error'); }
                });
                return false;
            };

            $(function () { CRM.loadAuditLogs(); });
        </script>
    @endpush
@endsection