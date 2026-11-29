@php
    $columns = $competitors['columns'] ?? [];
    $rows = $competitors['rows'] ?? [];
@endphp

<section id="compare" class="lp-section lp-section-alt">
    <div class="lp-container">
        <div class="lp-section-head">
            <h2>{{ __('Choosing Between RELXCRM, Broader Suites & Telecallers') }}</h2>
            <p>{{ __('See how RELXCRM stacks up when you need fast ad-to-WhatsApp attribution without heavy suite setup or auto-dialer overhead.') }}</p>
        </div>

        <div class="lp-compare-hint" aria-hidden="true">
            <span class="material-symbols-outlined" style="font-size:16px;">swipe</span>
            <span>{{ __('Swipe horizontally to compare all tools') }}</span>
        </div>

        <div class="lp-compare-wrap" role="region" aria-label="{{ __('CRM comparison table') }}" tabindex="0">
            <table class="lp-compare-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('What Matters Most') }}</th>
                        <th scope="col" class="is-relx">{{ __($columns['relxcrm'] ?? 'RELXCRM') }}</th>
                        <th scope="col">{{ __($columns['zoho'] ?? 'Zoho CRM / Bigin') }}</th>
                        <th scope="col">{{ __($columns['telecrm'] ?? 'TeleCRM') }}</th>
                        <th scope="col">{{ __($columns['freshsales'] ?? 'Freshsales / HubSpot') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <th scope="row">{{ __($row['criterion']) }}</th>
                            <td class="is-relx">{{ __($row['relxcrm']) }}</td>
                            <td>{{ __($row['zoho']) }}</td>
                            <td>{{ __($row['telecrm']) }}</td>
                            <td>{{ __($row['freshsales']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="lp-compare-note">
            <strong>{{ __('Choosing the right fit:') }}</strong>
            {{ __('Choose Zoho CRM / Bigin if you want an all-in-one suite with Zoho Books GST invoicing, TeleCRM if you run a high-volume SIM auto-dialer calling floor, or Freshsales / HubSpot for enterprise marketing automation. Choose :brand when you want fast ad-to-WhatsApp attribution, controlled-volume follow-ups, and strict monthly cap protection.', ['brand' => $brandName]) }}
        </p>
    </div>
</section>