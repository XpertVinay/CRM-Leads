@extends('legal.layout')

@section('title', __('How It Works, Workflows & Comparison'))
@section('meta_description', __('Detailed B2B/B2C workflows, 4-stage ad attribution, product scope boundaries, and CRM comparison for :brand.', ['brand' => $legal['brand_name']]))

@section('wide_content')
    @php
        $brandName = $catalog['brand']['name'] ?? 'RELXCRM';
        $workflowModes = $catalog['workflow_modes'] ?? [];
        $competitors = $catalog['competitors'] ?? [];
        $columns = $competitors['columns'] ?? [];
        $rows = $competitors['rows'] ?? [];
        $pillars = $catalog['growth_strategy']['pillars'] ?? [];
    @endphp

    <div class="lp-guide-hero">
        <div class="lp-eyebrow">
            <span class="material-symbols-outlined" style="font-size:16px;">menu_book</span>
            <span>{{ __('Detailed Product & Workflow Guide') }}</span>
        </div>
        <h1>{{ __('How :brand Works in Daily Sales Operations', ['brand' => $brandName]) }}</h1>
        <p>{{ __('Detailed workflow walkthroughs, 4-stage attribution rules, scope boundaries, and tool comparisons for teams ready to review every detail.') }}</p>
        <div class="lp-guide-jump">
            <a href="#workflows">{{ __('B2B & B2C Workflows') }}</a>
            <a href="#attribution">{{ __('4-Stage Attribution') }}</a>
            <a href="#scope">{{ __('Scope Boundaries') }}</a>
            <a href="#comparison">{{ __('CRM Comparison') }}</a>
            <a href="#growth">{{ __('Onboarding & Referrals') }}</a>
        </div>
    </div>

    <section id="workflows" class="lp-guide-section">
        <div class="lp-guide-section-head">
            <h2>{{ __('One Workspace for B2B Bulk Deals & Fast B2C Enquiries') }}</h2>
            <p>{{ __('See complete step-by-step workflows for consultative B2B deals and speed-to-lead B2C enquiries.') }}</p>
        </div>

        <div class="lp-guide-two-col">
            @foreach($workflowModes as $modeKey => $mode)
                <article class="lp-verify-card">
                    <span class="lp-scope-badge is-optional">{{ __($mode['tab_label']) }}</span>
                    <h3 class="lp-guide-card-title">{{ __($mode['heading']) }}</h3>
                    <p class="lp-verify-copy">{{ __($mode['summary']) }}</p>
                    <ul class="lp-check-list">
                        @foreach($mode['bullets'] as $bullet)
                            <li><span class="material-symbols-outlined">check_circle</span><span>{{ __($bullet) }}</span></li>
                        @endforeach
                    </ul>
                    <div class="lp-mode-steps" style="margin-top:1.1rem;">
                        @foreach($mode['steps'] as $stepIdx => $step)
                            <div class="lp-step-card">
                                <span class="lp-step-num">{{ $stepIdx + 1 }}</span>
                                <div>
                                    <strong>{{ __($step['title']) }}</strong>
                                    <div class="crm-muted" style="font-size:0.88rem;">{{ __($step['desc']) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section id="attribution" class="lp-guide-section">
        <div class="lp-scope-panel" style="margin-top:0;">
            <div class="lp-scope-header">
                <h2>{{ __('How Ad-to-Revenue Attribution Works (Zero False Conversions)') }}</h2>
                <p class="crm-muted">{{ __('Drop your /l/code link or /go/slug form into Instagram, Google Ads, Justdial, or IndiaMART auto-replies—zero complex API setup needed. A link click is never counted against your lead cap.') }}</p>
            </div>
            <div class="lp-scope-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));">
                <div class="lp-scope-item">
                    <span class="lp-scope-badge is-optional">1. {{ __('Click / Visit (Not Billed)') }}</span>
                    <strong>{{ __('Ad or Listing Click') }}</strong>
                    <p>{{ __('Visitor taps your short tracking link (/l/code) from Instagram, Google, Justdial, or IndiaMART. Logged as a visit—never counted toward your monthly cap.') }}</p>
                </div>
                <div class="lp-scope-item">
                    <span class="lp-scope-badge is-included">2. {{ __('Qualified Lead (Counts)') }}</span>
                    <strong>{{ __('Intent Capture Form') }}</strong>
                    <p>{{ __('Buyer fills budget, locality, or requirement fields on /go/slug before jumping to WhatsApp, filtering out accidental taps.') }}</p>
                </div>
                <div class="lp-scope-item">
                    <span class="lp-scope-badge is-included">3. {{ __('2-Way Follow-Up') }}</span>
                    <strong>{{ __('WhatsApp & Call Notes') }}</strong>
                    <p>{{ __('Sales reps reply on WhatsApp or click-to-call, log call outcomes manually, and schedule due-today reminders.') }}</p>
                </div>
                <div class="lp-scope-item">
                    <span class="lp-scope-badge is-included">4. {{ __('Closed-Won Revenue') }}</span>
                    <strong>{{ __('Deal Closure & ROAS') }}</strong>
                    <p>{{ __('Revenue is attributed to the originating ad campaign only when a deal moves to a Won stage.') }}</p>
                </div>
            </div>
        </div>
    </section>

    <section id="scope" class="lp-guide-section">
        <div class="lp-scope-panel" style="margin-top:0;">
            <div class="lp-scope-header">
                <h2>{{ __('Clear Boundaries: What RELXCRM Handles vs. Keeps Lightweight') }}</h2>
                <p class="crm-muted">{{ __('Designed to stay fast and affordable for Indian SMBs instead of forcing bloated dialer or accounting modules.') }}</p>
            </div>
            <div class="lp-scope-grid">
                <div class="lp-scope-item">
                    <span class="lp-scope-badge is-included">{{ __('Included') }}</span>
                    <strong>{{ __('Follow-Ups & Deal Closure Tracking') }}</strong>
                    <p>{{ __('Due-today & overdue reminders, customizable deal stages through Payment Pending / Won / Lost, activity timelines, and CSV exports.') }}</p>
                </div>
                <div class="lp-scope-item">
                    <span class="lp-scope-badge is-optional">{{ __('Click-to-Call + Logs') }}</span>
                    <strong>{{ __('Phone Calling & Activity Notes') }}</strong>
                    <p>{{ __('One-tap tel: calling from mobile/desktop and manual call outcome logging. Built-in SIM/cloud auto-dialers and call recording are intentionally omitted.') }}</p>
                </div>
                <div class="lp-scope-item">
                    <span class="lp-scope-badge is-boundary">{{ __('Out of Scope') }}</span>
                    <strong>{{ __('Statutory GST Invoicing & Tally Accounting') }}</strong>
                    <p>{{ __('Store buyer GSTIN and track deal values through payment closure; statutory GST tax invoicing, e-invoicing, and accounting stay in Tally, Zoho Books, or your billing tool.') }}</p>
                </div>
            </div>
        </div>
    </section>

    <section id="comparison" class="lp-guide-section">
        <div class="lp-guide-section-head">
            <h2>{{ __('Choosing Between RELXCRM, Broader Suites & Telecallers') }}</h2>
            <p>{{ __('Full side-by-side breakdown across focus, Day-1 setup, monthly cap guardrails, and calling/WhatsApp approach.') }}</p>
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
    </section>

    @if(!empty($pillars))
        <section id="growth" class="lp-guide-section">
            <div class="lp-guide-section-head">
                <h2>{{ __('Go Live in Minutes & Unlock Bonus Leads') }}</h2>
                <p>{{ __('Pick your industry template, finish the 5-step launch checklist for +3 bonus leads, and earn +10 leads + ₹500 renewal credit when you refer another business owner.') }}</p>
            </div>
            <div class="lp-growth-grid">
                @foreach($pillars as $pillar)
                    <article class="lp-growth-card">
                        <div class="lp-eyebrow" style="margin-bottom:0.55rem;">{{ __($pillar['eyebrow']) }}</div>
                        <h3>{{ __($pillar['title']) }}</h3>
                        <p class="crm-muted">{{ __($pillar['summary']) }}</p>
                        <ul class="lp-check-list" style="margin-top:0.85rem;">
                            @foreach(($pillar['tactics'] ?? []) as $tactic)
                                <li>
                                    <span class="material-symbols-outlined">check_circle</span>
                                    <span>{{ __($tactic) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <div class="lp-guide-cta-strip">
        <div>
            <strong>{{ __('Ready to verify billing, GST & legal policies?') }}</strong>
            <span class="lp-guide-cta-desc">{{ __('Check our complete FAQ, Razorpay billing rules, and Business Verification hub.') }}</span>
        </div>
        <div class="lp-guide-cta-actions">
            <a href="{{ route('guide.faq') }}" class="lp-btn-hero lp-btn-secondary">{{ __('Read All FAQs') }}</a>
            <a href="{{ route('legal.verification') }}" class="lp-btn-hero lp-btn-secondary">{{ __('Business Verification') }}</a>
            <a href="{{ route('register', ['plan' => 'freemium']) }}" class="lp-btn-hero lp-btn-primary">{{ __('Start Free — ₹0/mo') }}</a>
        </div>
    </div>
@endsection
