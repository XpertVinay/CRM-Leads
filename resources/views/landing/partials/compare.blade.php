@php
    $columns = $competitors['columns'] ?? [];
    $visualRows = [
        [
            'criterion' => 'Primary Focus',
            'relxcrm' => 'Ad-to-WhatsApp ROAS',
            'zoho' => 'Full ERP & Books Suite',
            'telecrm' => 'High-Volume Telecalling',
            'freshsales' => 'Enterprise Automation',
        ],
        [
            'criterion' => 'Day-1 Setup & Language',
            'relxcrm' => '30s Setup · EN / Hinglish / HI',
            'zoho' => 'Admin Layout Config',
            'telecrm' => 'SIM Dialer App Setup',
            'freshsales' => 'Multi-Tier Onboarding',
        ],
        [
            'criterion' => 'Monthly Bill Guardrails',
            'relxcrm' => '80% / 100% Auto-Pause',
            'zoho' => 'Per-Seat Tier Limits',
            'telecrm' => 'Per-Caller Seat Billing',
            'freshsales' => 'Seat + Contact Tiers',
        ],
        [
            'criterion' => 'WhatsApp Day-1 Fee',
            'relxcrm' => '₹0 Existing # + Cloud API',
            'zoho' => 'Marketplace Add-Ons',
            'telecrm' => 'SIM Dialer + Templates',
            'freshsales' => 'Paid Plan / Add-On',
        ],
    ];
@endphp

<section id="compare" class="lp-section lp-section-alt">
    <div class="lp-container">
        <div class="lp-section-head lp-reveal" data-lp-reveal>
            <div class="lp-eyebrow">{{ __('Quick Fit Check') }}</div>
            <h2>{{ __('RELXCRM vs. Broader Suites & Dialers') }}</h2>
            <p>{{ __('Scan the key differences at a glance—no walls of text.') }}</p>
        </div>

        <div class="lp-compare-hint" aria-hidden="true">
            <span class="material-symbols-outlined" style="font-size:16px;">swipe</span>
            <span>{{ __('Swipe horizontally to compare all tools') }}</span>
        </div>

        <div class="lp-compare-wrap lp-reveal" data-lp-reveal role="region" aria-label="{{ __('CRM comparison table') }}" tabindex="0">
            <table class="lp-compare-table lp-compare-table-compact">
                <thead>
                    <tr>
                        <th scope="col">{{ __('What Matters') }}</th>
                        <th scope="col" class="is-relx">{{ __($columns['relxcrm'] ?? 'RELXCRM') }}</th>
                        <th scope="col">{{ __($columns['zoho'] ?? 'Zoho CRM / Bigin') }}</th>
                        <th scope="col">{{ __($columns['telecrm'] ?? 'TeleCRM') }}</th>
                        <th scope="col">{{ __($columns['freshsales'] ?? 'Freshsales / HubSpot') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($visualRows as $row)
                        <tr>
                            <th scope="row">{{ __($row['criterion']) }}</th>
                            <td class="is-relx"><span class="lp-cmp-badge is-win">✓ {{ __($row['relxcrm']) }}</span></td>
                            <td><span class="lp-cmp-badge">{{ __($row['zoho']) }}</span></td>
                            <td><span class="lp-cmp-badge">{{ __($row['telecrm']) }}</span></td>
                            <td><span class="lp-cmp-badge">{{ __($row['freshsales']) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="lp-compare-cta-row">
            <span class="crm-muted">{{ __('Want a detailed feature-by-feature breakdown before choosing?') }}</span>
            <a href="{{ route('guide.workflow') }}#comparison" class="lp-inline-guide-link">
                <span>{{ __('Read Full CRM Comparison') }}</span>
                <span class="material-symbols-outlined" style="font-size:17px;">arrow_forward</span>
            </a>
        </div>
    </div>
</section>
