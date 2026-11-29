<section id="features" class="lp-section lp-section-alt">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">{{ __('Built for Daily Sales') }}</div>
            <h2>{{ __('Focused on Qualified Follow-Ups, Without Suite Bloat') }}</h2>
            <p>{{ __('Qualify enquiries at capture, follow up on time across WhatsApp and calls, and get your team productive on Day 1.') }}</p>
        </div>

        <div class="lp-bento">
            <article class="lp-feature-card">
                <div class="lp-feature-icon"><span class="material-symbols-outlined">link</span></div>
                <h3>{{ __('Ad Tracking Links & Qualification Forms') }}</h3>
                <p>{{ __('Create UTM-tagged enquiry links and intent forms (with budget, locality, or requirement fields) for Instagram, Google, Justdial, or IndiaMART.') }}</p>
            </article>

            <article class="lp-feature-card">
                <div class="lp-feature-icon"><span class="material-symbols-outlined">forum</span></div>
                <h3>{{ __('WhatsApp: Existing Number or Official API') }}</h3>
                <p>{{ __('Start on Day 1 with your existing business WhatsApp number (₹0 extra API fee), or connect Meta WhatsApp Cloud API & Coexistence anytime.') }}</p>
            </article>

            <article class="lp-feature-card">
                <div class="lp-feature-icon"><span class="material-symbols-outlined">view_kanban</span></div>
                <h3>{{ __('Visual Sales Pipeline & Follow-Ups') }}</h3>
                <p>{{ __('Track overdue, today, and upcoming follow-up reminders, move deals through Quote Sent and Payment Pending to closure, and flag stale deals automatically.') }}</p>
            </article>

            <article class="lp-feature-card">
                <div class="lp-feature-icon"><span class="material-symbols-outlined">tune</span></div>
                <h3>{{ __('Custom Fields for Your Vertical') }}</h3>
                <p>{{ __('Add fields like Retainer Budget, Property Type, Treatment, Loan Ticket Size, or GSTIN in seconds without needing a developer.') }}</p>
            </article>

            <article class="lp-feature-card">
                <div class="lp-feature-icon"><span class="material-symbols-outlined">monitoring</span></div>
                <h3>{{ __('Team Speed, ROI & CSV Exports') }}</h3>
                <p>{{ __('Monitor response speed, campaign-to-revenue ROI, and rep productivity, with sanitized one-click CSV/Excel exports for leads and reports.') }}</p>
            </article>

            <article class="lp-feature-card">
                <div class="lp-feature-icon"><span class="material-symbols-outlined">group</span></div>
                <h3>{{ __('Role-Based Team Access') }}</h3>
                <p>{{ __('Add sales reps and managers in a few clicks, and control who can view, edit, or export your customer database.') }}</p>
            </article>
        </div>

        {{-- 4-Milestone Anti-False-Conversion Attribution Flow --}}
        <div id="attribution-flow" class="lp-scope-panel" style="margin-bottom:1.5rem;">
            <div class="lp-scope-header">
                <h3>{{ __('How Ad-to-Revenue Attribution Works (Zero False Conversions)') }}</h3>
                <p class="crm-muted">{{ __('Drop your /l/code link or /go/slug form into Instagram, Google Ads, Justdial, or IndiaMART auto-replies—zero complex API setup needed. A link click is never counted against your lead cap.') }}</p>
            </div>
            <div class="lp-scope-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));">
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

        {{-- Post-Lead Workflow & Intentional Scope Clarity --}}
        <div class="lp-scope-panel">
            <div class="lp-scope-header">
                <h3>{{ __('Clear Boundaries: What RELXCRM Handles vs. Keeps Lightweight') }}</h3>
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
    </div>
</section>
