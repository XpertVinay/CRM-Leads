@extends('layouts.crm')

@section('title', __('Pipeline Settings') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Pipelines & Deal Stages') }}</h1>
            <p class="crm-muted" style="margin:0;">{{ __('Customize sales stages for B2B or B2C workflows and set Stale Days thresholds to flag inactive deals automatically.') }}</p>
        </div>
        <button type="button" class="crm-btn crm-btn-primary" onclick="CRM.modal('create-pipeline-modal')">+ {{ __('New Pipeline') }}</button>
    </div>

    <div class="crm-card">
        <div class="crm-table-wrap">
            <table class="crm-table" id="pipelines-table">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Default') }}</th>
                        <th>{{ __('Stages') }}</th>
                        <th>{{ __('Deals') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="pipelines-tbody"></tbody>
            </table>
        </div>
    </div>

    <!-- Create Pipeline Modal -->
    <div id="create-pipeline-modal" class="crm-modal-backdrop">
        <div class="crm-modal">
            <div class="crm-modal-header">
                <h2>{{ __('New Pipeline') }}</h2>
                <button type="button" class="crm-modal-close" onclick="CRM.closeModal('create-pipeline-modal')">&times;</button>
            </div>
            <form id="create-pipeline-form" onsubmit="return CRM.submitPipelineForm(event)">
                <div class="crm-form-group">
                    <label for="pipeline-name">{{ __('Pipeline Name') }} *</label>
                    <input type="text" id="pipeline-name" name="name" required class="crm-input">
                </div>
                <div class="crm-form-group">
                    <label><input type="checkbox" name="is_default" value="1"> {{ __('Default Pipeline') }}</label>
                </div>
                <div id="stages-container" class="crm-mb-1">
                    <label class="crm-label">{{ __('Stages') }}</label>
                    <div class="stage-row">
                        <input type="text" name="stages[0][name]" placeholder="{{ __('Stage name') }}" required class="crm-input">
                        <select name="stages[0][category]" class="crm-select">
                            <option value="open">{{ __('Open') }}</option>
                            <option value="won">{{ __('Won') }}</option>
                            <option value="lost">{{ __('Lost') }}</option>
                        </select>
                        <input type="number" name="stages[0][stale_days]" placeholder="{{ __('Stale days') }}" class="crm-input">
                    </div>
                </div>
                <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm" onclick="CRM.addStageRow()">+ {{ __('Add Stage') }}</button>
                <div class="crm-modal-footer">
                    <button type="button" class="crm-btn crm-btn-secondary"
                        onclick="CRM.closeModal('create-pipeline-modal')">{{ __('Cancel') }}</button>
                    <button type="submit" class="crm-btn crm-btn-primary">{{ __('Create Pipeline') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Pipeline Modal -->
    <div id="edit-pipeline-modal" class="crm-modal-backdrop">
        <div class="crm-modal">
            <div class="crm-modal-header">
                <h2>{{ __('Edit Pipeline') }}</h2>
                <button type="button" class="crm-modal-close" onclick="CRM.closeModal('edit-pipeline-modal')">&times;</button>
            </div>
            <form id="edit-pipeline-form" onsubmit="return CRM.submitEditPipelineForm(event)">
                <input type="hidden" id="edit-pipeline-id">
                <div class="crm-form-group">
                    <label for="edit-pipeline-name">{{ __('Pipeline Name') }} *</label>
                    <input type="text" id="edit-pipeline-name" name="name" required class="crm-input">
                </div>
                <div class="crm-form-group">
                    <label><input type="checkbox" id="edit-pipeline-default" name="is_default" value="1"> {{ __('Default Pipeline') }}</label>
                </div>
                <div class="crm-modal-footer">
                    <button type="button" class="crm-btn crm-btn-secondary"
                        onclick="CRM.closeModal('edit-pipeline-modal')">{{ __('Cancel') }}</button>
                    <button type="submit" class="crm-btn crm-btn-primary">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            CRM.loadPipelines = function () {
                $.get('{{ route("ajax.pipelines.index") }}', function (resp) {
                    var tbody = $('#pipelines-tbody');
                    tbody.empty();
                    var esc = CRM.escapeHtml;
                    (resp.data || []).forEach(function (p) {
                        var $row = $('<tr></tr>');
                        $row.append('<td>' + esc(p.name) + '</td>');
                        $row.append('<td>' + (p.is_default ? '✓' : '') + '</td>');
                        $row.append('<td>' + esc(p.stages ? p.stages.length : 0) + '</td>');
                        $row.append('<td>' + esc(p.deals_count || 0) + '</td>');
                        var $actions = $('<td></td>');
                        var $editBtn = $('<button type="button" class="crm-btn crm-btn-sm crm-btn-secondary"></button>').text(CRM.t('Edit')).on('click', function () {
                            CRM.openEditPipeline(p.id, p.name, !!p.is_default);
                        });
                        var $delBtn = $('<button type="button" class="crm-btn crm-btn-sm crm-btn-danger"></button>').text(CRM.t('Delete')).on('click', function () {
                            CRM.deletePipeline(p.id);
                        });
                        $actions.append($editBtn).append(' ').append($delBtn);
                        $row.append($actions);
                        tbody.append($row);
                    });
                });
            };

            CRM.stageIndex = 1;
            CRM.addStageRow = function () {
                var idx = CRM.stageIndex++;
                $('#stages-container').append(
                    '<div class="stage-row">' +
                    '<input type="text" name="stages[' + idx + '][name]" placeholder="' + CRM.escapeHtml(CRM.t('Stage name')) + '" required class="crm-input">' +
                    '<select name="stages[' + idx + '][category]" class="crm-select"><option value="open">' + CRM.escapeHtml(CRM.t('Open')) + '</option><option value="won">' + CRM.escapeHtml(CRM.t('Won')) + '</option><option value="lost">' + CRM.escapeHtml(CRM.t('Lost')) + '</option></select>' +
                    '<input type="number" name="stages[' + idx + '][stale_days]" placeholder="' + CRM.escapeHtml(CRM.t('Stale days')) + '" class="crm-input">' +
                    '</div>'
                );
            };

            CRM.submitPipelineForm = function (e) {
                e.preventDefault();
                var form = document.getElementById('create-pipeline-form');
                var stages = [];
                form.querySelectorAll('.stage-row').forEach(function (row) {
                    var name = row.querySelector('[name*="[name]"]').value;
                    var category = row.querySelector('[name*="[category]"]').value;
                    var staleDays = row.querySelector('[name*="[stale_days]"]').value;
                    if (name) stages.push({ name: name, category: category, stale_days: staleDays ? parseInt(staleDays) : null });
                });
                $.ajax({
                    url: '{{ route("ajax.pipelines.store") }}',
                    method: 'POST',
                    data: JSON.stringify({
                        name: form.querySelector('[name=name]').value,
                        is_default: form.querySelector('[name=is_default]').checked,
                        stages: stages
                    }),
                    contentType: 'application/json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') },
                    success: function () {
                        CRM.closeModal('create-pipeline-modal');
                        form.reset();
                        CRM.flash(CRM.t('Pipeline created.'), 'success');
                        CRM.loadPipelines();
                    },
                    error: function (xhr) { CRM.flash(xhr.responseJSON?.message || CRM.t('Request failed.'), 'error'); }
                });
                return false;
            };

            CRM.openEditPipeline = function (id, name, isDefault) {
                document.getElementById('edit-pipeline-id').value = id;
                document.getElementById('edit-pipeline-name').value = name || '';
                document.getElementById('edit-pipeline-default').checked = !!isDefault;
                CRM.modal('edit-pipeline-modal');
            };

            CRM.submitEditPipelineForm = function (e) {
                e.preventDefault();
                var id = document.getElementById('edit-pipeline-id').value;
                $.ajax({
                    url: '/ajax/pipelines/' + id,
                    method: 'PATCH',
                    data: JSON.stringify({
                        name: document.getElementById('edit-pipeline-name').value,
                        is_default: document.getElementById('edit-pipeline-default').checked
                    }),
                    contentType: 'application/json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') },
                    success: function () {
                        CRM.closeModal('edit-pipeline-modal');
                        CRM.flash(CRM.t('Pipeline updated.'), 'success');
                        CRM.loadPipelines();
                    },
                    error: function (xhr) { CRM.flash(xhr.responseJSON?.message || CRM.t('Request failed.'), 'error'); }
                });
                return false;
            };

            CRM.deletePipeline = function (id) {
                if (!confirm(CRM.t('Delete this pipeline?'))) return;
                $.ajax({
                    url: '/ajax/pipelines/' + id,
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') },
                    success: function () { CRM.flash(CRM.t('Pipeline deleted.'), 'success'); CRM.loadPipelines(); },
                    error: function (xhr) { CRM.flash(xhr.responseJSON?.message || CRM.t('Cannot delete.'), 'error'); }
                });
            };

            $(function () { CRM.loadPipelines(); });
        </script>
    @endpush
@endsection