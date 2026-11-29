<div>
    <div class="crm-grid crm-grid-3">
        <div class="crm-card">
            <div class="crm-muted">{{ __('Open Pipeline Value') }}</div>
            <h2 style="margin:0.25rem 0;">{{ \App\Support\LocaleHelper::formatMoney($metrics['total_pipeline_value']) }}</h2>
            <div class="crm-muted">{{ __('Weighted') }}: {{ \App\Support\LocaleHelper::formatMoney($metrics['weighted_pipeline_value']) }}</div>
        </div>
        <div class="crm-card">
            <div class="crm-muted">{{ __('Win Rate') }}</div>
            <h2 style="margin:0.25rem 0;">{{ $metrics['win_rate'] }}%</h2>
            <div class="crm-muted">{{ $metrics['won_count'] }} {{ __('won') }} / {{ $metrics['lost_count'] }} {{ __('lost') }}</div>
        </div>
        <div class="crm-card">
            <div class="crm-muted">{{ __('Won Revenue') }}</div>
            <h2 style="margin:0.25rem 0;">{{ \App\Support\LocaleHelper::formatMoney($metrics['won_revenue']) }}</h2>
            <div class="crm-muted">{{ __('Avg cycle') }}: {{ $metrics['avg_sales_cycle_days'] }} {{ __('days') }}</div>
        </div>
    </div>

    <div class="crm-card">
        <h3>{{ __('Stage Funnel') }}</h3>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Stage') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Deals') }}</th>
                        <th>{{ __('Total Amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($metrics['stage_funnel'] as $stage)
                        <tr>
                            <td>{{ $stage['stage_name'] }}</td>
                            <td><span class="crm-badge crm-badge-{{ $stage['category'] }}">{{ $stage['category'] }}</span></td>
                            <td>{{ $stage['deal_count'] }}</td>
                            <td>{{ \App\Support\LocaleHelper::formatMoney($stage['total_amount']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="crm-muted">{{ __('No stages configured.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
