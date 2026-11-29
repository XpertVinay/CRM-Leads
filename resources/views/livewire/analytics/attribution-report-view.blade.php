<div>
    <div class="crm-toolbar" style="margin-bottom:1rem;">
        <label class="crm-label" style="margin:0;">{{ __('Attribution Model:') }}</label>
        <select wire:model.live="model" class="crm-select" style="max-width:220px;">
            <option value="first_touch">{{ __('First Touch') }}</option>
            <option value="last_touch">{{ __('Last Touch') }}</option>
            <option value="linear">{{ __('Linear') }}</option>
        </select>
    </div>

    <div class="crm-card">
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Campaign') }}</th>
                        <th>{{ __('Clicks') }}</th>
                        <th>{{ __('Leads') }}</th>
                        <th>{{ __('Conversations') }}</th>
                        <th>{{ __('Won Deals') }}</th>
                        <th>{{ __('Ad Spend') }}</th>
                        <th>{{ __('Revenue') }}</th>
                        <th>{{ __('CPA') }}</th>
                        <th>{{ __('ROAS') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['campaigns'] as $row)
                        <tr>
                            <td>{{ $row['name'] }} <span class="crm-muted">({{ $row['code'] }})</span></td>
                            <td>{{ $row['clicks'] }}</td>
                            <td>{{ $row['leads'] }}</td>
                            <td>{{ $row['qualified_conversations'] }}</td>
                            <td>{{ $row['won_deals'] }}</td>
                            <td>{{ \App\Support\LocaleHelper::formatMoney($row['ad_spend']) }}</td>
                            <td>{{ \App\Support\LocaleHelper::formatMoney($row['revenue']) }}</td>
                            <td>{{ \App\Support\LocaleHelper::formatMoney($row['cpa']) }}</td>
                            <td>{{ $row['roas'] }}x</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="crm-muted">{{ __('No tracking links yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
