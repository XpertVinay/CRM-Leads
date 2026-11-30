@extends('layouts.crm')

@section('title', __('Organizations') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Organizations') }}</h1>
        </div>
    </div>

    <div class="crm-org-layout">
        <div class="crm-card" style="margin-bottom:0;">
            <div class="crm-card-header">
                <h2 class="crm-card-title">{{ __('Your Organizations') }}</h2>
                <span class="crm-badge">{{ $organizations->count() }}</span>
            </div>

            @if($organizations->isEmpty())
                <div style="padding:1.5rem; border:1px dashed var(--crm-border); border-radius:var(--crm-radius-md); text-align:center;"
                    class="crm-muted">
                    {{ __('No organizations available yet.') }}
                </div>
            @else
                <div class="crm-org-cards-grid">
                    @foreach($organizations as $org)
                        @php
                            $isCurrentOrg = $activeOrganization && $activeOrganization->id === $org->id;
                            $orgInitial = mb_strtoupper(mb_substr(trim((string) $org->name), 0, 1) ?: 'O');
                        @endphp
                        <article class="crm-org-card {{ $isCurrentOrg ? 'is-active' : '' }}">
                            <div class="crm-org-card-head">
                                <div class="crm-org-card-identity">
                                    <span class="crm-org-avatar" aria-hidden="true">{{ $orgInitial }}</span>
                                    <div style="min-width:0;">
                                        <div class="crm-org-card-title">{{ $org->name }}</div>
                                        <div class="crm-org-card-slug">{{ $org->slug }}</div>
                                    </div>
                                </div>
                                <span class="crm-badge crm-badge-{{ $org->status }}"
                                    style="text-transform:capitalize; flex-shrink:0;">{{ __(ucfirst($org->status)) }}</span>
                            </div>

                            <div class="crm-org-card-meta">
                                <x-role-badge :role="$org->pivot?->role ?? 'superadmin'" />
                                <span class="crm-org-meta-chip">{{ $org->timezone ?: 'UTC' }} &middot;
                                    {{ $org->currency ?: 'USD' }}</span>
                            </div>

                            <div class="crm-org-card-actions">
                                <div>
                                    @if($isCurrentOrg)
                                        <span class="crm-badge crm-badge-open">
                                            <span class="material-symbols-outlined" style="font-size:14px;">check_circle</span>
                                            <span>{{ __('Active') }}</span>
                                        </span>
                                    @elseif($org->isActive())
                                        <button type="button" class="crm-btn crm-btn-primary crm-btn-sm js-switch-org"
                                            data-org-id="{{ $org->id }}">{{ __('Switch') }}</button>
                                    @endif
                                </div>

                                @if(auth()->user()?->isSuperadmin())
                                    <div class="crm-org-card-admin-actions">
                                        <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm"
                                            onclick="CRM.openEditOrg({{ $org->id }}, @js($org->name), @js($org->primary_contact_email ?? ''), @js($org->timezone), @js($org->currency), @js($org->status))">{{ __('Edit') }}</button>
                                        <form method="POST" action="{{ route('superadmin.organizations.destroy', $org) }}"
                                            onsubmit="return confirm('{{ __('Delete this organization?') }}')" style="margin:0;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="crm-btn crm-btn-danger crm-btn-sm">{{ __('Delete') }}</button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="crm-card" style="margin-bottom:0;">
            <div class="crm-card-header">
                <h2 class="crm-card-title">{{ __('Provision New Organization') }}</h2>
            </div>
            <form method="POST" action="{{ route('organizations.store') }}">
                @csrf
                <div class="crm-form-group">
                    <label class="crm-label" for="org_name">{{ __('Organization Name') }}</label>
                    <input id="org_name" class="crm-input" type="text" name="name" required>
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="org_reg_id">{{ __('Registration Identifier (Optional)') }}</label>
                    <input id="org_reg_id" class="crm-input" type="text" name="registration_identifier">
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="org_email">{{ __('Primary Contact Email (Optional)') }}</label>
                    <input id="org_email" class="crm-input" type="email" name="primary_contact_email">
                </div>
                <div class="crm-grid crm-grid-2">
                    <div class="crm-form-group">
                        <label class="crm-label" for="org_timezone">{{ __('Timezone') }}</label>
                        <input id="org_timezone" class="crm-input" type="text" name="timezone" value="Asia/Kolkata">
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="org_currency">{{ __('Currency') }}</label>
                        <input id="org_currency" class="crm-input" type="text" name="currency" value="INR" maxlength="3" style="text-transform:uppercase;">
                    </div>
                </div>
                <button type="submit" class="crm-btn crm-btn-primary">{{ __('Create Organization') }}</button>
            </form>
        </div>
    </div>

    @if(auth()->user()?->isSuperadmin())
        <div id="superadmin-edit-org-modal" class="crm-modal-backdrop">
            <div class="crm-modal">
                <div class="crm-modal-header">
                    <h2>{{ __('Edit Organization') }}</h2>
                    <button type="button" class="crm-modal-close"
                        onclick="CRM.closeModal('superadmin-edit-org-modal')">&times;</button>
                </div>
                <form id="superadmin-edit-org-form" method="POST" action="">
                    @csrf
                    @method('PATCH')
                    <div class="crm-form-group">
                        <label class="crm-label">{{ __('Name') }}</label>
                        <input type="text" name="name" id="sa-org-name" class="crm-input" required>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label">{{ __('Primary Contact Email') }}</label>
                        <input type="email" name="primary_contact_email" id="sa-org-email" class="crm-input">
                    </div>
                    <div class="crm-grid crm-grid-2">
                        <div class="crm-form-group">
                            <label class="crm-label">{{ __('Timezone') }}</label>
                            <input type="text" name="timezone" id="sa-org-timezone" class="crm-input" required>
                        </div>
                        <div class="crm-form-group">
                            <label class="crm-label">{{ __('Currency') }}</label>
                            <input type="text" name="currency" id="sa-org-currency" class="crm-input" maxlength="3" required>
                        </div>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label">{{ __('Status') }}</label>
                        <select name="status" id="sa-org-status" class="crm-select">
                            <option value="active">{{ __('Active') }}</option>
                            <option value="suspended">{{ __('Suspended') }}</option>
                        </select>
                    </div>
                    <div class="crm-modal-footer">
                        <button type="button" class="crm-btn crm-btn-secondary"
                            onclick="CRM.closeModal('superadmin-edit-org-modal')">{{ __('Cancel') }}</button>
                        <button type="submit" class="crm-btn crm-btn-primary">{{ __('Save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($activeOrganization && $activeRole === 'org_admin')
        <div class="crm-card">
            <div class="crm-card-header">
                <h2 class="crm-card-title">{{ __('Active Organization Settings') }} ({{ $activeOrganization->name }})</h2>
            </div>
            <form method="POST" action="{{ route('organizations.update') }}">
                @csrf
                @method('PATCH')
                <div class="crm-grid crm-grid-2">
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit_org_name">{{ __('Name') }}</label>
                        <input id="edit_org_name" class="crm-input" type="text" name="name"
                            value="{{ $activeOrganization->name }}" required>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit_org_email">{{ __('Primary Contact Email') }}</label>
                        <input id="edit_org_email" class="crm-input" type="email" name="primary_contact_email"
                            value="{{ $activeOrganization->primary_contact_email }}">
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit_org_timezone">{{ __('Timezone') }}</label>
                        <input id="edit_org_timezone" class="crm-input" type="text" name="timezone"
                            value="{{ $activeOrganization->timezone }}" required>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit_org_currency">{{ __('Currency') }}</label>
                        <input id="edit_org_currency" class="crm-input" type="text" name="currency"
                            value="{{ $activeOrganization->currency }}" maxlength="3" required>
                    </div>
                </div>
                <button type="submit" class="crm-btn crm-btn-primary">{{ __('Save Settings') }}</button>
            </form>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        @if(auth()->user()?->isSuperadmin())
            window.CRM = window.CRM || {};
            window.CRM.openEditOrg = function (id, name, email, timezone, currency, status) {
                document.getElementById('superadmin-edit-org-form').action = '/superadmin/organizations/' + id;
                document.getElementById('sa-org-name').value = name || '';
                document.getElementById('sa-org-email').value = email || '';
                document.getElementById('sa-org-timezone').value = timezone || 'UTC';
                document.getElementById('sa-org-currency').value = currency || 'INR';
                document.getElementById('sa-org-status').value = status || 'active';
                CRM.modal('superadmin-edit-org-modal');
            };
        @endif

        $(function () {
            $('.js-switch-org').on('click', function () {
                var orgId = $(this).data('org-id');
                $.post('/ajax/organizations/switch', { organization_id: orgId })
                    .done(function () { window.location.reload(); })
                    .fail(function (xhr) { window.CrmUi.renderErrors(null, xhr); });
            });
        });
    </script>
@endpush