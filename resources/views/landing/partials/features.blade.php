<section id="features" class="lp-section lp-section-alt">
    <div class="lp-container">
        <div class="lp-section-head lp-reveal" data-lp-reveal>
            <div class="lp-eyebrow">{{ __('Visual Task Workspace') }}</div>
            <h2>{{ __('Built for Daily Speed—Zero Suite Bloat') }}</h2>
            <p>{{ __('Every screen maps to one job: capture, reply on WhatsApp, follow up, and close.') }}</p>
        </div>

        {{-- Interactive Animated 4-Stage Attribution Flow --}}
        <div id="attribution-flow" class="lp-flow-gui lp-reveal" data-lp-reveal>
            <div class="lp-flow-head">
                <div>
                    <h3>{{ __('How Ad-to-Revenue Attribution Works') }}</h3>
                    <span class="crm-muted">{{ __('Click any stage below to preview how zero-junk attribution works.') }}</span>
                </div>
                <a href="{{ route('guide.workflow') }}#attribution" class="lp-inline-guide-link">
                    <span>{{ __('Full Attribution Guide') }}</span>
                    <span class="material-symbols-outlined" style="font-size:17px;">arrow_forward</span>
                </a>
            </div>

            <div class="lp-flow-nodes" role="tablist" aria-label="{{ __('4-Stage Lead Flow') }}">
                <button type="button" class="lp-flow-node is-active" data-lp-flow-step="0" role="tab" aria-selected="true"
                    data-flow-detail="{{ __('Visitor taps /l/code from Instagram, Google, Justdial, or IndiaMART. Logged as a visit—₹0 billed.') }}">
                    <span class="lp-flow-step-num">1</span>
                    <span class="lp-flow-icon"><span class="material-symbols-outlined">ads_click</span></span>
                    <strong>{{ __('Ad Click') }}</strong>
                    <span class="lp-scope-badge is-optional">{{ __('₹0 · Not Billed') }}</span>
                </button>
                <span class="lp-flow-connector" aria-hidden="true"><i></i></span>

                <button type="button" class="lp-flow-node" data-lp-flow-step="1" role="tab" aria-selected="false"
                    data-flow-detail="{{ __('Buyer submits budget or requirement on /go/slug before WhatsApp—filtering out junk taps.') }}">
                    <span class="lp-flow-step-num">2</span>
                    <span class="lp-flow-icon"><span class="material-symbols-outlined">assignment_turned_in</span></span>
                    <strong>{{ __('Intent Form') }}</strong>
                    <span class="lp-scope-badge is-included">{{ __('Counts as 1 Lead') }}</span>
                </button>
                <span class="lp-flow-connector" aria-hidden="true"><i></i></span>

                <button type="button" class="lp-flow-node" data-lp-flow-step="2" role="tab" aria-selected="false"
                    data-flow-detail="{{ __('Rep replies in 1 tap on WhatsApp or Click-to-Call and schedules a due-today reminder.') }}">
                    <span class="lp-flow-step-num">3</span>
                    <span class="lp-flow-icon"><span class="material-symbols-outlined">forum</span></span>
                    <strong>{{ __('WhatsApp / Call') }}</strong>
                    <span class="lp-scope-badge is-included">{{ __('2-Way Follow-Up') }}</span>
                </button>
                <span class="lp-flow-connector" aria-hidden="true"><i></i></span>

                <button type="button" class="lp-flow-node" data-lp-flow-step="3" role="tab" aria-selected="false"
                    data-flow-detail="{{ __('Revenue credits back to the originating ad campaign only when the deal moves to Won.') }}">
                    <span class="lp-flow-step-num">4</span>
                    <span class="lp-flow-icon"><span class="material-symbols-outlined">paid</span></span>
                    <strong>{{ __('Deal Won') }}</strong>
                    <span class="lp-scope-badge is-included">{{ __('Verified ROAS') }}</span>
                </button>
            </div>

            <div class="lp-flow-inspector" aria-live="polite">
                <span class="material-symbols-outlined">tips_and_updates</span>
                <span data-lp-flow-detail>{{ __('Visitor taps /l/code from Instagram, Google, Justdial, or IndiaMART. Logged as a visit—₹0 billed.') }}</span>
            </div>
        </div>

        {{-- 6 Compact Visual Bento Cards --}}
        <div class="lp-bento">
            <article class="lp-feature-card lp-reveal" data-lp-reveal>
                <div class="lp-feature-top">
                    <div class="lp-feature-icon"><span class="material-symbols-outlined">link</span></div>
                    <div class="lp-mini-ui-pills"><span>/l/code</span><span>/go/slug</span></div>
                </div>
                <h3>{{ __('UTM Links & Intent Forms') }}</h3>
                <p>{{ __('Filter out junk taps with quick budget & locality forms.') }}</p>
            </article>

            <article class="lp-feature-card lp-reveal" data-lp-reveal>
                <div class="lp-feature-top">
                    <div class="lp-feature-icon"><span class="material-symbols-outlined">forum</span></div>
                    <div class="lp-mini-ui-pills"><span class="is-green">{{ __('₹0 Day-1') }}</span><span>{{ __('Cloud API') }}</span></div>
                </div>
                <h3>{{ __('Flexible WhatsApp Handoff') }}</h3>
                <p>{{ __('Start with your existing number or connect Meta Cloud API anytime.') }}</p>
            </article>

            <article class="lp-feature-card lp-reveal" data-lp-reveal>
                <div class="lp-feature-top">
                    <div class="lp-feature-icon"><span class="material-symbols-outlined">view_kanban</span></div>
                    <div class="lp-mini-ui-pills"><span>{{ __('Quote') }}</span><span class="is-amber">{{ __('Due Today') }}</span></div>
                </div>
                <h3>{{ __('Visual Kanban & Reminders') }}</h3>
                <p>{{ __('Spot overdue follow-ups and stalled deals at a glance.') }}</p>
            </article>

            <article class="lp-feature-card lp-reveal" data-lp-reveal>
                <div class="lp-feature-top">
                    <div class="lp-feature-icon"><span class="material-symbols-outlined">tune</span></div>
                    <div class="lp-mini-ui-pills"><span>{{ __('Budget') }}</span><span>{{ __('GSTIN') }}</span></div>
                </div>
                <h3>{{ __('1-Click Industry Fields') }}</h3>
                <p>{{ __('Auto-load fields for Builders, Clinics, IT, Loans, or Wholesale.') }}</p>
            </article>

            <article class="lp-feature-card lp-reveal" data-lp-reveal>
                <div class="lp-feature-top">
                    <div class="lp-feature-icon"><span class="material-symbols-outlined">monitoring</span></div>
                    <div class="lp-mini-spark" aria-hidden="true"><i style="height:40%;"></i><i style="height:68%;"></i><i style="height:95%;"></i></div>
                </div>
                <h3>{{ __('Ad ROAS & CSV Export') }}</h3>
                <p>{{ __('Compare closed revenue per campaign and export clean CSVs.') }}</p>
            </article>

            <article class="lp-feature-card lp-reveal" data-lp-reveal>
                <div class="lp-feature-top">
                    <div class="lp-feature-icon"><span class="material-symbols-outlined">group</span></div>
                    <div class="lp-mini-ui-pills"><span>{{ __('Admin') }}</span><span>{{ __('Rep') }}</span></div>
                </div>
                <h3>{{ __('Role-Based Team Privacy') }}</h3>
                <p>{{ __('Control who can view, edit, or export customer numbers.') }}</p>
            </article>
        </div>

        {{-- Compact Visual Scope Pill Strip (Full details moved to /how-it-works#scope) --}}
        <div class="lp-scope-strip lp-reveal" data-lp-reveal>
            <div class="lp-scope-strip-items">
                <span class="lp-scope-chip is-included">
                    <span class="material-symbols-outlined">check_circle</span>
                    <span>{{ __('Included: Pipeline, Follow-Ups & CSV') }}</span>
                </span>
                <span class="lp-scope-chip is-optional">
                    <span class="material-symbols-outlined">call</span>
                    <span>{{ __('Included: Click-to-Call + Manual Logs') }}</span>
                </span>
                <span class="lp-scope-chip is-boundary">
                    <span class="material-symbols-outlined">block</span>
                    <span>{{ __('Out of Scope: Auto-Dialer & Tally GST Invoicing') }}</span>
                </span>
            </div>
            <a href="{{ route('guide.workflow') }}#scope" class="lp-inline-guide-link">
                <span>{{ __('Scope & Verification Details') }}</span>
                <span class="material-symbols-outlined" style="font-size:17px;">arrow_forward</span>
            </a>
        </div>
    </div>
</section>
