@extends('layouts.crm')

@section('title', __('Dashboard') . ' — ' . $organization->name)

@section('content')
    <div class="crm-page-header">
        <div>
            <div class="crm-flex crm-mb-1">
                <span class="crm-muted"
                    style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em;">
                    {{ now()->timezone($organization->timezone)->format('l, M j') }}
                </span>
            </div>
            <h1 class="crm-page-title">{{ __('CRM Dashboard') }}</h1>
            <p class="crm-muted" style="margin: 0;">
                {{ __('Organization') }}: <strong>{{ $organization->name }}</strong> &middot; {{ __('Timezone') }}:
                {{ $organization->timezone }} &middot; {{ __('Currency') }}: {{ $organization->currency }}
            </p>
        </div>
        <div class="crm-flex">
            <a href="{{ route('reports.export') }}" class="crm-btn crm-btn-secondary">
                <span class="material-symbols-outlined" style="font-size: 18px;">file_download</span>
                <span>{{ __('Export Report') }}</span>
            </a>
            <a href="{{ route('leads.index') }}" class="crm-btn crm-btn-primary">
                <span class="material-symbols-outlined" style="font-size: 18px;">add_circle</span>
                <span>{{ __('New Lead') }}</span>
            </a>
        </div>
    </div>

    @php
        $canManageOrgGrowth = auth()->user()?->isSuperadmin()
            || auth()->user()?->hasPermissionIn($organization, 'organization.settings');
    @endphp
    @if(isset($growth) && $canManageOrgGrowth)
        @php
            $gUsage = $growth['usage'] ?? [];
            $gReferral = $growth['referral'] ?? [];
            $gChecklist = $growth['checklist'] ?? [];
            $gEnrich = $growth['enrichment'] ?? [];
            $isFreemium = !empty($gUsage['is_freemium']);
            $leadPct = (int) ($gUsage['lead_usage_percent'] ?? 0);
        @endphp
        <div class="crm-dashboard-growth-grid">
            {{-- Plan & Quota Guardrails Card --}}
            @if(!empty($gUsage['has_plan']))
                <div class="crm-card" style="padding:1.15rem;">
                    <div
                        style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.65rem;">
                        <div>
                            <div class="crm-muted" style="font-size:0.74rem; text-transform:uppercase; font-weight:700;">
                                {{ __('Active Workspace Plan') }}</div>
                            <strong style="font-size:1.08rem;">{{ $gUsage['plan_name'] }}</strong>
                        </div>
                        <span class="crm-badge {{ $isFreemium ? 'crm-badge-warning' : 'crm-badge-active' }}">
                            {{ $isFreemium ? __('Limited Freemium') : __('Paid Plan') }}
                        </span>
                    </div>

                    <div style="margin-bottom:0.75rem;">
                        <div style="display:flex; justify-content:space-between; font-size:0.82rem; margin-bottom:0.25rem;">
                            <span>{{ __('Monthly Leads') }}</span>
                            <strong>
                                {{ $gUsage['leads_used'] }} / {{ $gUsage['effective_lead_limit'] }}
                                @if(($gUsage['bonus_lead_credits'] ?? 0) > 0)
                                    <span class="crm-muted" style="font-weight:500;">(+{{ $gUsage['bonus_lead_credits'] }}
                                        {{ __('bonus') }})</span>
                                @endif
                            </strong>
                        </div>
                        <div style="height:8px; border-radius:999px; background:#e2e8f0; overflow:hidden;">
                            <div
                                style="height:100%; width:{{ $leadPct }}%; background:{{ $leadPct >= 100 ? '#dc2626' : ($leadPct >= 80 ? '#d97706' : '#4f46e5') }};">
                            </div>
                        </div>
                    </div>

                    <div
                        style="display:flex; flex-wrap:wrap; gap:0.65rem; font-size:0.78rem; color:#475569; margin-bottom:0.85rem;">
                        <span>{{ __('Seats') }}: <strong>{{ $gUsage['users_used'] }}/{{ $gUsage['user_limit'] }}</strong></span>
                        <span>·</span>
                        <span>{{ __('Campaigns') }}:
                            <strong>{{ $gUsage['campaigns_used'] }}/{{ $gUsage['campaign_limit'] ?? '∞' }}</strong></span>
                        <span>·</span>
                        <span>{{ __('Links') }}:
                            <strong>{{ $gUsage['tracking_links_used'] }}/{{ $gUsage['tracking_link_limit'] ?? '∞' }}</strong></span>
                    </div>

                    <div style="display:flex; flex-wrap:wrap; gap:0.5rem;">
                        @if($isFreemium || $leadPct >= 80)
                            <a href="{{ route('subscription.index') }}" class="crm-btn crm-btn-primary crm-btn-sm">
                                {{ $leadPct >= 100 ? __('Quota Full — Upgrade Now') : __('Upgrade to Starter / Gold') }}
                            </a>
                        @else
                            <a href="{{ route('subscription.index') }}" class="crm-btn crm-btn-secondary crm-btn-sm">
                                {{ __('Manage Billing') }}
                            </a>
                        @endif
                        <button type="button" id="open-feedback-modal-btn" class="crm-btn crm-btn-secondary crm-btn-sm">
                            {{ __('Request Integration') }}
                        </button>
                    </div>
                </div>
            @endif

            {{-- Onboarding & Engagement Checklist --}}
            <div class="crm-card" style="padding:1.15rem;">
                <div
                    style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.65rem;">
                    <div>
                        <div class="crm-muted" style="font-size:0.74rem; text-transform:uppercase; font-weight:700;">
                            {{ __('Engagement & Product Enrichment') }}</div>
                        <strong style="font-size:1.05rem;">{{ __('Quick-Start Activation') }}
                            ({{ $gChecklist['completed_count'] ?? 0 }}/{{ $gChecklist['total_count'] ?? 5 }})</strong>
                    </div>
                    <span class="crm-badge crm-badge-open">{{ $gChecklist['percent'] ?? 0 }}%</span>
                </div>

                <div style="display:grid; gap:0.42rem; font-size:0.82rem;">
                    @foreach(($gChecklist['steps'] ?? []) as $step)
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem;">
                            <span
                                style="display:flex; align-items:center; gap:0.4rem; {{ $step['completed'] ? 'text-decoration:line-through; color:#64748b;' : '' }}">
                                <span class="material-symbols-outlined"
                                    style="font-size:16px; color:{{ $step['completed'] ? '#16a34a' : '#94a3b8' }};">
                                    {{ $step['completed'] ? 'check_circle' : 'radio_button_unchecked' }}
                                </span>
                                <span>{{ __($step['title']) }}</span>
                            </span>
                            @if(!$step['completed'])
                                @if(($step['action_type'] ?? '') === 'modal')
                                    <button type="button" id="open-enrich-modal-btn" class="crm-btn crm-btn-secondary crm-btn-sm"
                                        style="padding:0.2rem 0.55rem; font-size:0.74rem;">
                                        {{ __($step['action_label']) }}
                                    </button>
                                @elseif(!empty($step['action_url']))
                                    <a href="{{ $step['action_url'] }}" class="crm-btn crm-btn-secondary crm-btn-sm"
                                        style="padding:0.2rem 0.55rem; font-size:0.74rem;">
                                        {{ __($step['action_label']) }}
                                    </a>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- B2B Referral & Organization Attraction Loop --}}
            <div class="crm-card" style="padding:1.15rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.5rem;">
                    <div>
                        <div class="crm-muted" style="font-size:0.74rem; text-transform:uppercase; font-weight:700;">
                            {{ __('B2B Referral & Rewards') }}</div>
                        <strong style="font-size:1.05rem;">{{ __('Invite Partner Businesses') }}</strong>
                    </div>
                    <span class="crm-badge crm-badge-won">{{ $gReferral['code'] ?? '' }}</span>
                </div>
                <p class="crm-muted" style="font-size:0.8rem; margin:0 0 0.6rem;">
                    {{ __('Both orgs get +5 bonus leads at signup; earn +10 leads & ₹500 credit when they upgrade to Starter or Gold.') }}
                </p>
                    <div style="display:flex; gap:0.4rem; margin-bottom:0.65rem; min-width:0;">
                        <input id="dashboard-referral-url" type="text" class="crm-input" readonly
                        value="{{ $gReferral['url'] ?? '' }}" style="flex:1; min-width:0; font-size:0.76rem; padding:0.4rem
                        0.55rem;">
                        <button type="button" id="copy-referral-link-btn" class="crm-btn crm-btn-secondary crm-btn-sm"
                            style="flex-shrink:0;">{{ __('Copy') }}</button>
                    </div>
                        <div
                            style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.45rem; font-size:0.78rem;">
                            <span>
                                {{ __('Referred') }}: <strong>{{ $gReferral['referred_count'] ?? 0 }}</strong> ·
                                {{ __('Bonus Leads') }}: <strong>+{{ $gReferral['bonus_leads_earned'] ?? 0 }}</strong>
                            </span>
                            <a target="_blank" rel="noopener"
                                href="https://wa.me/?text={{ rawurlencode('Try RELXCRM free for WhatsApp & Ad Lead CRM (₹0 forever, 10 leads/mo + 5 bonus leads via my invite): ' . ($gReferral['url'] ?? '')) }}"
                                class="crm-btn crm-btn-secondary crm-btn-sm" style="padding:0.25rem 0.6rem; font-size:0.75rem;">
                                {{ __('Share on WhatsApp') }}
                            </a>
                        </div>
                    </div>
                </div>
    @endif

            <div class="crm-card crm-mb-2">
                <form id="dashboard-filter-form" class="crm-toolbar">
                    <input type="date" name="date_from" title="From Date">
                    <input type="date" name="date_to" title="To Date">
                    <select name="campaign_id">
                        <option value="">{{ __('All Campaigns') }}</option>
                        @foreach($campaigns as $campaign)
                            <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="source" placeholder="{{ __('Source (e.g. facebook)') }}">
                    <select name="assigned_user_id">
                        <option value="">{{ __('All Employees') }}</option>
                        @foreach($members as $member)
                            <option value="{{ $member->id }}">{{ $member->name }}</option>
                        @endforeach
                    </select>
                    <select name="status">
                        <option value="">{{ __('All Statuses') }}</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st }}">{{ __(ucwords(str_replace('_', ' ', $st))) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="crm-btn crm-btn-primary crm-btn-sm">{{ __('Apply Filters') }}</button>
                    <button type="button" id="dashboard-filter-reset"
                        class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Reset') }}</button>
                </form>
            </div>

            <div class="crm-kpi-grid" id="dashboard-kpis">
                <div class="crm-kpi-card">
                    <div class="crm-kpi-head">
                        <span class="crm-kpi-label">{{ __('Total Leads') }}</span>
                        <span class="crm-kpi-icon"><span class="material-symbols-outlined"
                                style="font-size:20px;">groups</span></span>
                    </div>
                    <div class="crm-kpi-value" data-kpi="total_leads">{{ $metrics['kpis']['total_leads'] }}</div>
                </div>
                <div class="crm-kpi-card">
                    <div class="crm-kpi-head">
                        <span class="crm-kpi-label">{{ __('New Leads') }}</span>
                        <span class="crm-kpi-icon"><span class="material-symbols-outlined"
                                style="font-size:20px;">fiber_new</span></span>
                    </div>
                    <div class="crm-kpi-value" data-kpi="new_leads">{{ $metrics['kpis']['new_leads'] }}</div>
                </div>
                <div class="crm-kpi-card">
                    <div class="crm-kpi-head">
                        <span class="crm-kpi-label">{{ __("Today's Leads") }}</span>
                        <span class="crm-kpi-icon"><span class="material-symbols-outlined"
                                style="font-size:20px;">today</span></span>
                    </div>
                    <div class="crm-kpi-value" data-kpi="todays_leads">{{ $metrics['kpis']['todays_leads'] }}</div>
                </div>
                <div class="crm-kpi-card">
                    <div class="crm-kpi-head">
                        <span class="crm-kpi-label">{{ __('Monthly Leads') }}</span>
                        <span class="crm-kpi-icon"><span class="material-symbols-outlined"
                                style="font-size:20px;">calendar_month</span></span>
                    </div>
                    <div class="crm-kpi-value" data-kpi="monthly_leads">{{ $metrics['kpis']['monthly_leads'] }}</div>
                </div>
                <div class="crm-kpi-card">
                    <div class="crm-kpi-head">
                        <span class="crm-kpi-label">{{ __('Unassigned Leads') }}</span>
                        <span class="crm-kpi-icon" style="color: var(--crm-tertiary);"><span
                                class="material-symbols-outlined" style="font-size:20px;">person_off</span></span>
                    </div>
                    <div class="crm-kpi-value" data-kpi="unassigned_leads">{{ $metrics['kpis']['unassigned_leads'] }}</div>
                </div>
                <div class="crm-kpi-card">
                    <div class="crm-kpi-head">
                        <span class="crm-kpi-label">{{ __('Follow-ups Due') }}</span>
                        <span class="crm-kpi-icon" style="color: var(--crm-tertiary);"><span
                                class="material-symbols-outlined" style="font-size:20px;">event_upcoming</span></span>
                    </div>
                    <div class="crm-kpi-value" data-kpi="follow_ups_due">{{ $metrics['kpis']['follow_ups_due'] }}</div>
                </div>
                <div class="crm-kpi-card">
                    <div class="crm-kpi-head">
                        <span class="crm-kpi-label">{{ __('Qualified Leads') }}</span>
                        <span class="crm-kpi-icon"><span class="material-symbols-outlined"
                                style="font-size:20px;">verified</span></span>
                    </div>
                    <div class="crm-kpi-value" data-kpi="qualified_leads">{{ $metrics['kpis']['qualified_leads'] }}</div>
                </div>
                <div class="crm-kpi-card">
                    <div class="crm-kpi-head">
                        <span class="crm-kpi-label">{{ __('Won Deals') }}</span>
                        <span class="crm-kpi-icon" style="color: var(--crm-success);"><span
                                class="material-symbols-outlined" style="font-size:20px;">emoji_events</span></span>
                    </div>
                    <div class="crm-kpi-value" data-kpi="won_deals">{{ $metrics['kpis']['won_deals'] }}</div>
                </div>
                <div class="crm-kpi-card">
                    <div class="crm-kpi-head">
                        <span class="crm-kpi-label">{{ __('Lost Deals') }}</span>
                        <span class="crm-kpi-icon" style="color: var(--crm-danger);"><span class="material-symbols-outlined"
                                style="font-size:20px;">cancel</span></span>
                    </div>
                    <div class="crm-kpi-value" data-kpi="lost_deals">{{ $metrics['kpis']['lost_deals'] }}</div>
                </div>
                <div class="crm-kpi-card">
                    <div class="crm-kpi-head">
                        <span class="crm-kpi-label">{{ __('Conversion Rate') }}</span>
                        <span class="crm-kpi-icon"><span class="material-symbols-outlined"
                                style="font-size:20px;">trending_up</span></span>
                    </div>
                    <div class="crm-kpi-value" data-kpi="conversion_rate">{{ $metrics['kpis']['conversion_rate'] }}%</div>
                </div>
            </div>

            <div class="crm-chart-grid">
                <div class="crm-card">
                    <div class="crm-card-header">
                        <h3 class="crm-card-title">{{ __('Leads Over Time') }}</h3>
                    </div>
                    <div id="chart-leads-over-time"></div>
                </div>
                <div class="crm-card">
                    <div class="crm-card-header">
                        <h3 class="crm-card-title">{{ __('Lead Conversion Funnel') }}</h3>
                    </div>
                    <div id="chart-conversion-funnel"></div>
                </div>
                <div class="crm-card">
                    <div class="crm-card-header">
                        <h3 class="crm-card-title">{{ __('Leads by Source') }}</h3>
                    </div>
                    <div id="chart-leads-by-source"></div>
                </div>
                <div class="crm-card">
                    <div class="crm-card-header">
                        <h3 class="crm-card-title">{{ __('Leads by Employee') }}</h3>
                    </div>
                    <div id="chart-leads-by-employee"></div>
                </div>
            </div>

            <div class="crm-chart-grid">
                <div class="crm-card">
                    <div class="crm-card-header">
                        <h3 class="crm-card-title">{{ __('Overdue Follow-ups') }}</h3>
                    </div>
                    <div id="widget-overdue-followups">
                        @forelse($metrics['follow_ups']['overdue'] as $fu)
                            <div class="crm-list-item">
                                <span><strong>{{ $fu->lead?->fullName() ?? 'Lead' }}</strong> <span
                                        class="crm-muted">({{ $fu->type }})</span></span>
                                <span
                                    class="crm-badge crm-badge-lost">{{ $fu->due_at->timezone($organization->timezone)->format('M d, H:i') }}</span>
                            </div>
                        @empty
                            <p class="crm-muted">{{ __('No overdue follow-ups.') }}</p>
                        @endforelse
                    </div>
                </div>
                <div class="crm-card">
                    <div class="crm-card-header">
                        <h3 class="crm-card-title">{{ __("Today's & Upcoming Follow-ups") }}</h3>
                    </div>
                    <div id="widget-today-followups">
                        @forelse($metrics['follow_ups']['today'] as $fu)
                            <div class="crm-list-item">
                                <span><strong>{{ $fu->lead?->fullName() ?? 'Lead' }}</strong> <span
                                        class="crm-muted">({{ $fu->type }})</span></span>
                                <span class="crm-badge crm-badge-open">{{ __('Today') }}
                                    {{ $fu->due_at->timezone($organization->timezone)->format('H:i') }}</span>
                            </div>
                        @empty
                            <p class="crm-muted">{{ __('No follow-ups due today.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="crm-card">
                <div class="crm-card-header">
                    <h3 class="crm-card-title">{{ __('Campaign Performance') }}</h3>
                    <a href="{{ route('campaigns.index') }}" class="crm-muted"
                        style="font-weight: 600; font-size: 0.82rem;">{{ __('See all') }} &rsaquo;</a>
                </div>
                <div class="crm-table-wrap">
                    <table class="crm-table">
                        <thead>
                            <tr>
                                <th>{{ __('Campaign') }}</th>
                                <th>{{ __('Platform') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Clicks') }}</th>
                                <th>{{ __('Leads') }}</th>
                                <th>{{ __('Qualified') }}</th>
                                <th>{{ __('Won') }}</th>
                                <th>{{ __('Conv. Rate') }}</th>
                            </tr>
                        </thead>
                        <tbody id="dashboard-campaign-rows">
                            @forelse($metrics['campaign_performance'] as $cp)
                                <tr>
                                    <td><a href="{{ route('campaigns.show', $cp['id']) }}"
                                            style="font-weight: 600;">{{ $cp['name'] }}</a></td>
                                    <td>{{ $cp['platform'] }}</td>
                                    <td><span class="crm-badge">{{ $cp['status'] }}</span></td>
                                    <td>{{ $cp['metrics']['clicks'] ?? 0 }}</td>
                                    <td>{{ $cp['metrics']['leads'] ?? 0 }}</td>
                                    <td>{{ $cp['metrics']['qualified_leads'] ?? 0 }}</td>
                                    <td>{{ $cp['metrics']['won_deals'] ?? 0 }}</td>
                                    <td><strong>{{ $cp['metrics']['conversion_rate'] ?? 0 }}%</strong></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="crm-muted">{{ __('No campaigns created yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            {{-- Enrich Business Profile Modal --}}
            <div id="enrich-profile-modal" class="crm-modal-backdrop" aria-hidden="true">
                <div class="crm-modal">
                    <div class="crm-modal-header">
                        <h3>{{ __('Enrich Business Profile (+3 Bonus Leads)') }}</h3>
                        <button type="button" class="crm-modal-close"
                            data-close-modal="#enrich-profile-modal">&times;</button>
                    </div>
                    <form id="enrich-profile-form">
                        <div class="crm-form-group">
                            <label class="crm-label">{{ __('Industry Vertical') }}</label>
                            <select name="industry_vertical" class="crm-input" required>
                                @foreach(($industries ?? []) as $indKey => $ind)
                                    <option value="{{ $indKey }}" @selected(($growth['enrichment']['industry_vertical'] ?? '') === $indKey)>
                                        {{ __($ind['label']) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="crm-form-row">
                            <div class="crm-form-group">
                                <label class="crm-label">{{ __('Sales Team Size') }}</label>
                                <select name="team_size_band" class="crm-input" required>
                                    <option value="solo">{{ __('Solo Founder (1)') }}</option>
                                    <option value="2-5">{{ __('Small Team (2–5)') }}</option>
                                    <option value="6-15">{{ __('Growing Team (6–15)') }}</option>
                                    <option value="16+">{{ __('Larger Team (16+)') }}</option>
                                </select>
                            </div>
                            <div class="crm-form-group">
                                <label class="crm-label">{{ __('Monthly Enquiry Goal') }}</label>
                                <input type="number" name="monthly_lead_goal" class="crm-input" min="1" max="100000"
                                    value="{{ $growth['enrichment']['monthly_lead_goal'] ?? 25 }}">
                            </div>
                        </div>
                        <div class="crm-form-group">
                            <label class="crm-label">{{ __('Primary Lead Channels') }}</label>
                            <div style="display:flex; flex-wrap:wrap; gap:0.65rem; font-size:0.84rem;">
                                @foreach(['WhatsApp', 'Instagram Ads', 'Google Search', 'Justdial', 'IndiaMART', 'Website'] as $ch)
                                    <label style="display:inline-flex; align-items:center; gap:0.3rem;">
                                        <input type="checkbox" name="primary_channels[]" value="{{ $ch }}"
                                            @checked($ch === 'WhatsApp')>
                                        <span>{{ __($ch) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="crm-form-group">
                            <label style="display:inline-flex; align-items:center; gap:0.4rem; font-size:0.84rem;">
                                <input type="checkbox" name="apply_industry_template" value="1" checked>
                                <span>{{ __('Auto-add recommended custom fields for my industry vertical') }}</span>
                            </label>
                        </div>
                        <div id="enrich-profile-feedback" class="crm-muted"
                            style="font-size:0.82rem; margin-bottom:0.65rem;"></div>
                        <div class="crm-modal-footer">
                            <button type="button" class="crm-btn crm-btn-secondary"
                                data-close-modal="#enrich-profile-modal">{{ __('Cancel') }}</button>
                            <button type="submit"
                                class="crm-btn crm-btn-primary">{{ __('Save & Unlock Bonus Leads') }}</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Product Enrichment / Integration Request Modal --}}
            <div id="product-feedback-modal" class="crm-modal-backdrop" aria-hidden="true">
                <div class="crm-modal">
                    <div class="crm-modal-header">
                        <h3>{{ __('Request Integration or Suggest Improvement') }}</h3>
                        <button type="button" class="crm-modal-close"
                            data-close-modal="#product-feedback-modal">&times;</button>
                    </div>
                    <form id="product-feedback-form">
                        <div class="crm-form-row">
                            <div class="crm-form-group">
                                <label class="crm-label">{{ __('Category') }}</label>
                                <select name="category" class="crm-input" required>
                                    <option value="integration">{{ __('Channel / Integration') }}</option>
                                    <option value="feature_request">{{ __('Feature Request') }}</option>
                                    <option value="workflow">{{ __('Pipeline / Workflow') }}</option>
                                    <option value="ux">{{ __('UI / Ease of Use') }}</option>
                                </select>
                            </div>
                            <div class="crm-form-group">
                                <label class="crm-label">{{ __('Requested Tool / Channel (Optional)') }}</label>
                                <input type="text" name="requested_channel" class="crm-input"
                                    placeholder="{{ __('e.g. IndiaMART API, Tally, Google Sheets') }}">
                            </div>
                        </div>
                        <div class="crm-form-group">
                            <label class="crm-label">{{ __('What would help your team close faster?') }}</label>
                            <textarea name="message" class="crm-input" rows="3" required
                                placeholder="{{ __('Describe your workflow or integration need...') }}"></textarea>
                        </div>
                        <div id="product-feedback-status" class="crm-muted"
                            style="font-size:0.82rem; margin-bottom:0.65rem;"></div>
                        <div class="crm-modal-footer">
                            <button type="button" class="crm-btn crm-btn-secondary"
                                data-close-modal="#product-feedback-modal">{{ __('Close') }}</button>
                            <button type="submit" class="crm-btn crm-btn-primary">{{ __('Submit Feedback') }}</button>
                        </div>
                    </form>
                </div>
            </div>
@endsection

        @push('scripts')
            <script>
                $(function () {
                    var initialMetrics = @json($metrics);

                    function renderDashboard(data) {
                        $.each(data.kpis || {}, function (key, val) {
                            var display = key === 'conversion_rate' ? (val + '%') : val;
                            $('[data-kpi="' + key + '"]').text(display);
                        });
                        CrmCharts.renderBars('#chart-leads-over-time', (data.charts || {}).leads_over_time, '#4f46e5');
                        CrmCharts.renderBars('#chart-conversion-funnel', (data.charts || {}).conversion_funnel, '#059669');
                        CrmCharts.renderBars('#chart-leads-by-source', (data.charts || {}).leads_by_source, '#3525cd');
                        CrmCharts.renderBars('#chart-leads-by-employee', (data.charts || {}).leads_by_employee, '#a44100');
                    }

                    renderDashboard(initialMetrics);

                    $('#dashboard-filter-form').on('submit', function (e) {
                        e.preventDefault();
                        $.get('/ajax/dashboard/metrics', $(this).serialize(), function (resp) {
                            renderDashboard(resp.data);
                        });
                    });

                    $('#dashboard-filter-reset').on('click', function () {
                        $('#dashboard-filter-form')[0].reset();
                        $('#dashboard-filter-form').trigger('submit');
                    });

                    $('#copy-referral-link-btn').on('click', function () {
                        var input = document.getElementById('dashboard-referral-url');
                        if (!input) return;
                        navigator.clipboard?.writeText(input.value);
                        $(this).text('{{ __('Copied!') }}');
                        setTimeout(() => $(this).text('{{ __('Copy') }}'), 1800);
                    });

                    $('#open-enrich-modal-btn').on('click', function () {
                        $('#enrich-profile-modal').addClass('open');
                    });
                    $('#open-feedback-modal-btn').on('click', function () {
                        $('#product-feedback-modal').addClass('open');
                    });
                    $('[data-close-modal]').on('click', function () {
                        $($(this).data('close-modal')).removeClass('open');
                    });

                    $('#enrich-profile-form').on('submit', function (e) {
                        e.preventDefault();
                        var channels = [];
                        $(this).find('input[name="primary_channels[]"]:checked').each(function () {
                            channels.push($(this).val());
                        });
                        $.ajax({
                            url: '{{ route('ajax.growth.enrich') }}',
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                            contentType: 'application/json',
                            data: JSON.stringify({
                                industry_vertical: $(this).find('[name="industry_vertical"]').val(),
                                team_size_band: $(this).find('[name="team_size_band"]').val(),
                                monthly_lead_goal: parseInt($(this).find('[name="monthly_lead_goal"]').val() || '25', 10),
                                primary_channels: channels.length ? channels : ['WhatsApp'],
                                apply_industry_template: $(this).find('[name="apply_industry_template"]').is(':checked')
                            })
                        }).done(function (resp) {
                            $('#enrich-profile-feedback').css('color', '#15803d').text(resp.message || window.CRM.t('Saved!'));
                            setTimeout(() => window.location.reload(), 900);
                        }).fail(function (xhr) {
                            $('#enrich-profile-feedback').css('color', '#b91c1c').text(xhr.responseJSON?.message || window.CRM.t('Unable to save profile.'));
                        });
                    });

                    $('#product-feedback-form').on('submit', function (e) {
                        e.preventDefault();
                        $.ajax({
                            url: '{{ route('ajax.growth.feedback') }}',
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                            contentType: 'application/json',
                            data: JSON.stringify({
                                category: $(this).find('[name="category"]').val(),
                                requested_channel: $(this).find('[name="requested_channel"]').val(),
                                message: $(this).find('[name="message"]').val()
                            })
                        }).done(function (resp) {
                            $('#product-feedback-status').css('color', '#15803d').text(resp.message || window.CRM.t('Feedback saved!'));
                            $('#product-feedback-form')[0].reset();
                            setTimeout(() => $('#product-feedback-modal').removeClass('open'), 1000);
                        }).fail(function (xhr) {
                            $('#product-feedback-status').css('color', '#b91c1c').text(xhr.responseJSON?.message || window.CRM.t('Unable to submit feedback.'));
                        });
                    });
                });
            </script>
        @endpush