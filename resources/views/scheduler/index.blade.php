@extends('layouts.crm')

@section('title', __('Round-Robin Scheduler') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Round-Robin Assignment Scheduler') }}</h1>
            <p class="crm-muted">{{ __('Automatically distribute unassigned leads and closing deals to available team members with queue-backed high-performance alerts.') }}</p>
        </div>
        <div class="crm-toolbar">
            <button type="button" id="scheduler-run-now-btn" class="crm-btn crm-btn-primary">
                {{ __('Run Scheduler Now') }}
            </button>
        </div>
    </div>

    <div class="crm-kpi-grid crm-mb-2">
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Scheduler Status') }}</div>
            <div class="crm-kpi-value">{{ $config->is_enabled ? __('Active') : __('Paused') }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Unassigned Leads') }}</div>
            <div class="crm-kpi-value">{{ $unassignedLeadsCount }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Unassigned Open Deals') }}</div>
            <div class="crm-kpi-value">{{ $unassignedDealsCount }}</div>
        </div>
        <div class="crm-kpi-card">
            <div class="crm-kpi-label">{{ __('Available Team Members') }}</div>
            <div class="crm-kpi-value">{{ collect($members)->where('is_available_for_assignment', true)->where('availability_status', 'available')->where('role', '!=', 'read_only')->count() }}</div>
        </div>
    </div>

    <div class="crm-card crm-mb-2">
        <h2 class="crm-section-title">{{ __('Round-Robin & Queue Alert Settings') }}</h2>
        <form id="scheduler-config-form" class="crm-form-grid">
            <label class="crm-checkbox">
                <input type="checkbox" name="is_enabled" value="1" @checked($config->is_enabled)>
                <span>{{ __('Enable Automatic Round-Robin Scheduler (every 5 minutes)') }}</span>
            </label>
            <label class="crm-checkbox">
                <input type="checkbox" name="assign_leads" value="1" @checked($config->assign_leads)>
                <span>{{ __('Auto-assign Unassigned Leads') }}</span>
            </label>
            <label class="crm-checkbox">
                <input type="checkbox" name="assign_deals" value="1" @checked($config->assign_deals)>
                <span>{{ __('Auto-assign Unassigned Open Deals (Deal Closing)') }}</span>
            </label>
            <label class="crm-checkbox">
                <input type="checkbox" name="deal_closing_alert_enabled" value="1" @checked($config->deal_closing_alert_enabled)>
                <span>{{ __('Send Deal Closing-Soon Reminders') }}</span>
            </label>

            <div class="crm-field">
                <label>{{ __('Closing Reminder Window (hours)') }}</label>
                <input type="number" name="deal_closing_window_hours" class="crm-input" min="1" max="720" value="{{ $config->deal_closing_window_hours }}">
            </div>
            <div class="crm-field">
                <label>{{ __('Chunk Batch Size') }}</label>
                <input type="number" name="batch_size" class="crm-input" min="10" max="500" value="{{ $config->batch_size }}">
            </div>
            <div class="crm-field">
                <label>{{ __('Max Assignments Per Run') }}</label>
                <input type="number" name="max_assignments_per_run" class="crm-input" min="1" max="10000" value="{{ $config->max_assignments_per_run }}">
            </div>
            <div class="crm-field">
                <label>{{ __('Alert Digest Threshold (items/rep)') }}</label>
                <input type="number" name="digest_threshold" class="crm-input" min="1" max="100" value="{{ $config->digest_threshold }}">
            </div>
            <div class="crm-field">
                <label>{{ __('Mail Rate Limit (per minute)') }}</label>
                <input type="number" name="mail_rate_limit_per_minute" class="crm-input" min="10" max="1000" value="{{ $config->mail_rate_limit_per_minute }}">
            </div>

            <div>
                <button type="submit" class="crm-btn crm-btn-primary">{{ __('Save Settings') }}</button>
            </div>
        </form>
    </div>

    <div class="crm-card crm-mb-2">
        <h2 class="crm-section-title">{{ __('Team Availability & Capacity') }}</h2>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Team Member') }}</th>
                        <th>{{ __('Role') }}</th>
                        <th>{{ __('Available') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Active Leads / Cap') }}</th>
                        <th>{{ __('Active Deals / Cap') }}</th>
                        <th>{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($members as $member)
                        <tr data-user-id="{{ $member['user_id'] }}">
                            <td>
                                <div><strong>{{ $member['name'] }}</strong></div>
                                <div class="crm-muted">{{ $member['email'] }}</div>
                            </td>
                            <td><code>{{ $member['role'] }}</code></td>
                            <td>
                                <input type="checkbox" class="member-available" @checked($member['is_available_for_assignment'])>
                            </td>
                            <td>
                                <select class="crm-input member-status">
                                    @foreach ($availabilityStatuses as $st)
                                        <option value="{{ $st }}" @selected($member['availability_status'] === $st)>{{ strtoupper($st) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                {{ $member['active_leads'] }} /
                                <input type="number" class="crm-input member-max-leads" style="width:80px;display:inline-block" min="1" placeholder="∞" value="{{ $member['max_active_leads'] }}">
                            </td>
                            <td>
                                {{ $member['active_deals'] }} /
                                <input type="number" class="crm-input member-max-deals" style="width:80px;display:inline-block" min="1" placeholder="∞" value="{{ $member['max_active_deals'] }}">
                            </td>
                            <td>
                                <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm save-member-btn">{{ __('Save') }}</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="crm-card">
        <h2 class="crm-section-title">{{ __('Recent Background Scheduler Runs') }}</h2>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Queue') }}</th>
                        <th>{{ __('Processed') }}</th>
                        <th>{{ __('Alerts Sent') }}</th>
                        <th>{{ __('Duration (ms)') }}</th>
                        <th>{{ __('Finished At') }}</th>
                    </tr>
                </thead>
                <tbody id="scheduler-runs-body">
                    @forelse ($recentRuns as $run)
                        <tr>
                            <td>#{{ $run->id }}</td>
                            <td><span class="crm-badge">{{ $run->status }}</span></td>
                            <td><code>{{ $run->queue }}</code></td>
                            <td>{{ $run->records_processed }}</td>
                            <td>{{ $run->alerts_sent }}</td>
                            <td>{{ $run->duration_ms ?? '—' }}</td>
                            <td>{{ $run->finished_at?->toDateTimeString() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="crm-muted">{{ __('No scheduler runs recorded yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    document.getElementById('scheduler-config-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const payload = {
            is_enabled: form.querySelector('[name="is_enabled"]').checked,
            assign_leads: form.querySelector('[name="assign_leads"]').checked,
            assign_deals: form.querySelector('[name="assign_deals"]').checked,
            deal_closing_alert_enabled: form.querySelector('[name="deal_closing_alert_enabled"]').checked,
            deal_closing_window_hours: Number(form.querySelector('[name="deal_closing_window_hours"]').value),
            batch_size: Number(form.querySelector('[name="batch_size"]').value),
            max_assignments_per_run: Number(form.querySelector('[name="max_assignments_per_run"]').value),
            digest_threshold: Number(form.querySelector('[name="digest_threshold"]').value),
            mail_rate_limit_per_minute: Number(form.querySelector('[name="mail_rate_limit_per_minute"]').value),
        };

        const res = await fetch('{{ route("ajax.scheduler.config") }}', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify(payload),
        });
        if (res.ok) window.location.reload();
    });

    document.querySelectorAll('.save-member-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const row = btn.closest('tr');
            const userId = row.dataset.userId;
            const payload = {
                is_available_for_assignment: row.querySelector('.member-available').checked,
                availability_status: row.querySelector('.member-status').value,
                max_active_leads: row.querySelector('.member-max-leads').value ? Number(row.querySelector('.member-max-leads').value) : null,
                max_active_deals: row.querySelector('.member-max-deals').value ? Number(row.querySelector('.member-max-deals').value) : null,
            };

            const res = await fetch(`/ajax/scheduler/members/${userId}/availability`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify(payload),
            });
            if (res.ok) btn.textContent = '{{ __("Saved") }}';
        });
    });

    document.getElementById('scheduler-run-now-btn')?.addEventListener('click', async () => {
        const res = await fetch('{{ route("ajax.scheduler.run") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });
        if (res.ok) window.location.reload();
    });
});
</script>
@endpush
