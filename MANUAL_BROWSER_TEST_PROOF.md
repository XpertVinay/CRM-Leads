# RELXCRM — Manual Browser Testing Proof & Verification Report

**Application:** RELXCRM (`CRM-B2B-B2C`)  
**Environment:** `http://localhost:8000` (`crm_web` / `php:8.4-apache`, `crm_mysql` / MySQL 8.0, `APP_ENV=local`, `APP_DEBUG=true`)  
**Browser Tested:** Google Chrome (`1440×900` desktop & `390×844` mobile viewports)  
**Test Date:** 2026-11-29  

---

## Executive Summary

| Metric | Initial Run | After Fixes & Retest |
| --- | ---: | ---: |
| **Total Test Cases Executed** | **56** | **56** |
| **Passed** | **53** | **56** |
| **Failed** | **3** | **0** |
| **Pass Rate** | **94.6%** | **100.0%** |

All core multi-tenant CRM, dual-mode B2B/B2C lead capture, pipeline Kanban, attribution, WhatsApp inbox, RBAC (system roles, custom `support_agent` role, and per-user allow/deny overrides), subscription paywall, localization, and platform superadmin workflows functioned end-to-end in Google Chrome. Three defects found in the initial run (`PUB-ASSET-01`, `BUG-02`, `BUG-03`) were fixed, rebuilt/reloaded in `crm_web`, and verified passing on retest alongside 15/15 PHPUnit feature regression tests (`163` assertions).

---

## Fixes Applied & Retest Evidence (`3 / 3 Fixed & Passed`)

| Test ID | Area | Fix Applied | Retest Evidence (Google Chrome) | Retest Status |
| :--- | :--- | :--- | :--- | :---: |
| **PUB-ASSET-01** | Static Assets / PWA | Commented out Apache's default `Alias /icons/` in [Dockerfile](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/Dockerfile#L21-L23) (`/etc/apache2/mods-available/alias.conf`) and rebuilt `crm_web` so `public/icons/*` is served from `DocumentRoot`. | `GET http://localhost:8000/icons/icon-192x192.png` returned **HTTP 200** (`image/png`, `25,268` bytes); `/` , `/privacy-policy`, and `/login` loaded with `console_errs=[]`, `net_errs=[]`. | **PASS** |
| **BUG-02** | Subscription Paywall / Topbar | Exempted `ajax.notifications.*` in [EnsureActiveSubscription.php](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/app/Modules/Subscriptions/Middleware/EnsureActiveSubscription.php#L24-L31) so the shared CRM topbar notification fetch works on `/subscription`. | Logged in as `pending@beta.local` on `/subscription`: both page background fetches and direct `GET /ajax/notifications` returned **HTTP 200** (`console_errs=[]`, `net_errs=[]`, zero `402` errors). | **PASS** |
| **BUG-03** | Analytics / Attribution | Updated [ROASAggregator.php](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/app/Modules/Analytics/Services/ROASAggregator.php#L74) (`L74` & `L103`) to compute `CPA = Ad Spend ÷ Won Deals`, matching [attribution.blade.php](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/resources/views/analytics/attribution.blade.php#L18). | On `/analytics/attribution` (`Last Touch`): `WhatsApp Festive Click-to-Chat` (`1` Won Deal, `₹15,000.00` spend) displayed **`CPA: ₹15,000.00`**; `Meta Demo Capture Form` (`0` Won Deals, `₹45,000.00` spend) displayed **`CPA: ₹0.00`**; totals `cpa: 60000`, `roas: 3`. | **PASS** |

**PHPUnit Feature Regression Verification (Post-Fix):**
- `php artisan test tests/Feature/Analytics/AnalyticsNotificationsGdprTest.php tests/Feature/Subscriptions/SubscriptionSystemTest.php tests/Feature/Tenancy/DevVerificationSeederAndRbacAuditTest.php` → **15 passed, 163 assertions, 0 failed**.

---

## Initial Run Defects (Resolved Above)

| Test ID | Area | Severity | Initial Failure & Root Cause |
| :--- | :--- | :--- | :--- |
| **PUB-ASSET-01** | Static Assets / PWA | **High** | `GET http://localhost:8000/icons/icon-192x192.png` initially returned **HTTP 404 Not Found** because Apache's default `Alias /icons/` in `php:8.4-apache` overrode `DocumentRoot/icons/` ([icon-192x192.png](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/public/icons/icon-192x192.png)). *(Fixed & verified PASS)* |
| **BUG-02** | Subscription Paywall / Topbar | **Medium** | On `/subscription` for `pending@beta.local`, the shared layout ([crm.blade.php](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/resources/views/layouts/crm.blade.php)) polled `GET /ajax/notifications`, which returned **HTTP 402** inside `subscription.active` ([web.php](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/routes/web.php#L238)). *(Fixed & verified PASS)* |
| **BUG-03** | Analytics / Attribution | **Medium** | [ROASAggregator.php](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/app/Modules/Analytics/Services/ROASAggregator.php#L74) previously divided Ad Spend by `$leads` instead of `$won`, contradicting the Metric Guide (`CPA = Ad Spend ÷ Won Deals`). *(Fixed & verified PASS)* |

### Minor Visual / Data Observations (Non-Blocking)
- **Landing Hero Mockup:** On `/` (`1440×900`), the phone preview renders `Monthly Lead Cap20 / 25` without a space between `Cap` and `20 / 25`.
- **Plan Card Pluralization:** On `/subscription` and `/register`, the Freemium card displays `1 users` instead of `1 user`.
- **Seeded Workspace State:** On Acme Tech India (`organization_id=2`), `/whatsapp/chat` displayed duplicate conversation rows for `Anita Rao` (`id=1,3`) and `Kiran Menon` (`id=2,4`) from prior seeder runs (all showing `Template Only` as `last_inbound_at` was >24h old on `2026-11-25`/`2026-11-26`), and `/subscription` showed `TEAM SEATS & LIMITS: 16 / 5`.

---

## Complete Test Execution Log (`56 Test Cases`)

### 1. Public Landing Page, Localization, Legal & PWA (`11 Passed`)

| ID | Test Case | Expected Result | Observed Result | Status |
| :--- | :--- | :--- | :--- | :---: |
| **PUB-01** | Landing page load & language modal (`GET /`) | HTTP 200, brand & pricing cards visible, first-visit `#crm-lang-modal` interactive, no desktop overflow | HTTP 200, title `'RELXCRM — WhatsApp & Sales CRM for Indian Businesses'`, `#crm-lang-modal` appeared and dismissed on selecting English, Freemium/Starter/Gold cards rendered, `overflow=False` | **PASS** |
| **PUB-ASSET-01** | PWA icon served at `/icons/icon-192x192.png` | HTTP 200 image asset | *Initial:* 404 due to Apache `/icons/` alias. *After fix ([Dockerfile](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/Dockerfile)):* HTTP `200` (`image/png`, `25,268` bytes), 0 console/network errors | **PASS** |
| **PUB-02** | Landing interactive widgets | B2B/B2C mode tabs, industry pills, and FAQ accordions respond to clicks without JS errors | `mode_tabs=8` (`switched=True`), `industry_btns=6` (`clicked=True`), `faq_items=8` (`clicked=True`), 0 JS errors | **PASS** |
| **PUB-03** | Mobile responsive layout (`390×844`) | No horizontal overflow on mobile viewport | `overflow_mobile=False` | **PASS** |
| **PUB-04** | Locale switching (`/locale/hi` & `/locale/en`) | Hindi locale renders Devanagari translations; English restores English copy | `/locale/hi` HTTP 200 (`has_devanagari=True`), `/locale/en` HTTP 200 (`back_to_en=True`) | **PASS** |
| **PUB-05** | Privacy Policy (`GET /privacy-policy`) | HTTP 200 with Privacy Policy content | HTTP 200, contains `'Privacy'`, 0 JS errors | **PASS** |
| **PUB-06** | Terms of Service (`GET /terms-of-service`) | HTTP 200 with Terms content | HTTP 200, contains `'Terms'`, 0 JS errors | **PASS** |
| **PUB-07** | Refund & Billing Policy (`GET /refund-billing-policy`) | HTTP 200 with Refund/Billing content | HTTP 200, contains `'Refund'`, 0 JS errors | **PASS** |
| **PUB-08** | XML Sitemap (`GET /sitemap.xml`) | HTTP 200 valid `<urlset>` XML | HTTP 200, contains `urlset` | **PASS** |
| **PUB-09** | Offline fallback (`GET /offline.html`) | HTTP 200 offline page | HTTP 200, contains `'Offline'` | **PASS** |
| **PUB-10** | PWA & Crawler metadata (`/manifest.webmanifest`, `/sw.js`, `/robots.txt`) | All return HTTP 200 | `manifest=200`, `sw=200`, `robots=200` | **PASS** |

---

### 2. Public Lead Capture & Tracking Links (`4 Passed`)

| ID | Test Case | Expected Result | Observed Result | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TRK-01** | Public capture form (`GET` & `POST /go/acme-demo-q4`) | Form renders custom fields (`City Tier`, `Monthly Budget`), saves lead, and redirects to WhatsApp | HTTP 200, custom fields rendered, submitted `BrowserQA PublicLead` (`+919876500111`, `Tier 1`, `25000`), redirected to `https://api.whatsapp.com/send/?phone=919999000100&...`, and verified in `/leads` (`LEAD-01`) | **PASS** |
| **TRK-02** | Unavailable capture slug (`GET /go/nonexistent-slug-qa`) | Graceful 404/unavailable response without 500 | Returned HTTP `404 Not Found` cleanly | **PASS** |
| **TRK-03** | Tracking Links manager (`GET /tracking-links`) | Lists seeded links (`acme-meta-q4`, `acme-wa-fest`) and attribution guidance | HTTP 200, seeded tracking links visible, 0 JS errors | **PASS** |
| **TRK-04** | Short link click redirect (`GET /l/acme-meta-q4`) | Logs click and redirects (`302`) to `destination_url` | Returned HTTP `302` with `Location: https://acme.example.com/demo` | **PASS** |

---

### 3. Authentication, Invitations & 2-Step Registration (`5 Passed`)

| ID | Test Case | Expected Result | Observed Result | Status |
| :--- | :--- | :--- | :--- | :---: |
| **AUTH-01** | Expired invitation (`/invitations/dev_expired_invite_token_acme_001/accept`) | Renders expired invitation notice for `expired-invite@acme.local` | HTTP 200, rendered expired state for `expired-invite@acme.local` (`Acme Tech India`) | **PASS** |
| **AUTH-02** | Valid pending invitation (`/invitations/dev_pending_invite_token_acme_001/accept`) | Renders acceptance form for `pending-invite@acme.local` | HTTP 200, rendered acceptance form for `pending-invite@acme.local` (`Acme Tech India`) | **PASS** |
| **AUTH-03** | Invalid login (`POST /login` with bad credentials) | Rejects login with error message | Stayed on `/login`, displayed `'The provided credentials do not match our records.'` | **PASS** |
| **AUTH-04** | 2-step org registration & coupon validation (`/register`) | Rejects `EXPIRED10` (422), applies `WELCOME20`, disables coupon on Freemium, provisions org & redirects to `/dashboard` | `EXPIRED10` -> `'This coupon has expired.'` (expected HTTP 422); `WELCOME20` -> `'Coupon applied successfully.'` (`-₹499`, `₹2,000` on Starter); `#coupon_code` disabled on Freemium; registered `qa.freemium.1795954927@example.com` and redirected to `/dashboard` | **PASS** |
| **AUTH-05** | Logout (`POST /logout` via user menu) | Terminates session and redirects to `/login` | Redirected cleanly to `http://localhost:8000/login` | **PASS** |

---

### 4. Org Admin Core CRM & Pipeline Flows (`admin@acme.local` on Acme Tech India) (`15 Passed`)

| ID | Test Case | Expected Result | Observed Result | Status |
| :--- | :--- | :--- | :--- | :---: |
| **ADMIN-01** | Org Admin login & dashboard (`admin@acme.local`) | Redirects to `/dashboard` with Acme Tech India active | Redirected to `/dashboard`, `Acme Tech India` active, 0 JS errors | **PASS** |
| **ADMIN-02** | Topbar Global Search, User Menu & Notifications | Search `'Zenith'` returns matching leads/contacts; user menu shows `Org Admin` badge; notifications toggle works | Global search returned `LEADS [ACME-2026-0001] Anita Rao` and `CONTACTS Anita Rao`; `Org Admin` badge displayed | **PASS** |
| **LEAD-01** | Leads Inbox list (`GET /leads`) | Displays seeded leads and public lead captured in `TRK-01` | Seeded leads (`Anita Rao`, `Rajesh Kulkarni`, `Sneha Verma`, `Arjun Desai`) and `BrowserQA PublicLead` all visible | **PASS** |
| **LEAD-02** | Create B2B Lead via modal | Creates lead via AJAX and persists across page reload | Created `QALead1795955172 Enterprise` (`QA Corp 1795955172`), visible after full reload | **PASS** |
| **LEAD-03** | Lead Detail, WhatsApp note & Convert Wizard (`/leads/16`) | Saves discussion message and converts lead into Account, Contact & Deal | Saved message via `#js-lead-message-form` and converted via `#js-convert-lead-form`; `'Converted on'` banner persisted on reload | **PASS** |
| **LEAD-04** | Leads CSV Export (`GET /leads/export`) | HTTP 200 CSV download with lead data | HTTP 200, `text/csv; charset=UTF-8`, `1409` bytes containing `Anita` | **PASS** |
| **CAMP-01** | Campaigns CRUD & Detail (`/campaigns`, `/campaigns/{id}`) | Lists seeded campaigns, creates new campaign, persists & opens detail | Seeded `Q4 Meta Lead Gen Ads` visible; created `QA Browser Campaign 1795955172`; opened `/campaigns/6` | **PASS** |
| **FU-01** | Follow-ups list & create (`/follow-ups`) | Displays overdue/today/upcoming buckets and creates follow-up | Seeded items visible; created `QA Browser Follow-up 1795955172`, persisted on reload | **PASS** |
| **ACC-01** | Accounts CRUD & Detail (`/accounts`, `/accounts/{id}`) | Lists `Zenith Logistics Pvt Ltd`, creates account & opens detail | `Zenith Logistics Pvt Ltd` visible; created `QA Temp Account 1795955172`; `/accounts/{id}` showed linked `Anita Rao` | **PASS** |
| **CNT-01** | Contacts CRUD, Detail & GDPR Export (`/contacts`, `/ajax/contacts/{id}/gdpr-export`) | Lists `Anita Rao`, creates contact, opens detail & exports GDPR JSON | Created `QAContact1795955172 Tester`; `/contacts/{id}` loaded; GDPR export returned HTTP 200 JSON with `anita.rao@zenith-logistics.in` | **PASS** |
| **DEAL-01** | Deals Kanban, Stale badge, Create & Detail (`/deals`, `/deals/{id}`) | Shows stages, stale `Zenith Warehouse Add-on`, creates deal & opens detail | Stages `Discovery`/`Qualified`/`Proposal Sent`/`Closed Won` visible; created `QA Browser Deal 1795955172`; `/deals/{id}` loaded | **PASS** |
| **DEAL-02** | Kanban Stage Transition & Pipeline Switcher (`/deals`) | Moving deal stage persists after reload; switching pipeline loads `B2C Fast Track` | Moved `QA Browser Deal` to `Proposal Sent` (persisted after reload); switched `#kanban-pipeline-select` and verified `Kiran Annual Pro Plan` | **PASS** |
| **DEAL-03** | Closed Lost Reason Modal (`/deals`) | Selecting `Closed Lost` prompts `#lost-reason-modal`, saves reason & persists | `#lost-reason-modal` opened; submitted reason; `QA Browser Deal` persisted in `Closed Lost` after reload | **PASS** |
| **PIP-01** | Pipeline Settings (`/settings/pipelines`) | Lists `Enterprise B2B Pipeline` and `B2C Fast Track` stages | Both pipelines and stages rendered cleanly | **PASS** |
| **SET-01** | Organization Settings (`/settings/organization`) | Displays `ACME` prefix & saves `PATCH /ajax/organizations/settings` | Prefix `ACME` loaded; save succeeded with 0 JS/network errors | **PASS** |

---

### 5. WhatsApp, Analytics, Reports, Billing, Team, Custom Fields & Audit Logs (`13 Passed`)

| ID | Test Case | Expected Result | Observed Result | Status |
| :--- | :--- | :--- | :--- | :---: |
| **WA-01** | WhatsApp Inbox (`/whatsapp/chat`) | Lists conversations (`Anita Rao`, `Kiran Menon`), loads messages & window status | Loaded cleanly with 0 JS errors; switching conversation worked *(see minor duplicate-row note above)* | **PASS** |
| **WA-02** | WhatsApp Settings (`/whatsapp/settings`) | Shows connected WABA & synced templates | Displayed `waba_dev_acme_001` and templates `welcome_utility`, `promo_offer` | **PASS** |
| **REP-01** | Reports & CSV Export (`/reports`, `/reports/export`) | Loads reports page and downloads CSV | `/reports` HTTP 200; `/reports/export` HTTP 200 (`342` bytes) | **PASS** |
| **ANA-01** | Executive Analytics (`/analytics/executive`) | HTTP 200, executive dashboard renders cleanly | HTTP 200, 0 JS/network errors | **PASS** |
| **ANA-02** | Attribution Analytics (`/analytics/attribution`) | HTTP 200, attribution table renders | HTTP 200, 0 JS/network errors | **PASS** |
| **ANA-03** | Productivity Analytics (`/analytics/productivity`) | HTTP 200, productivity metrics render | HTTP 200, 0 JS/network errors | **PASS** |
| **ANA-04** | WhatsApp Health Analytics (`/analytics/whatsapp-health`) | HTTP 200, WhatsApp health metrics render | HTTP 200, 0 JS/network errors | **PASS** |
| **ANA-05** | Attribution Model Switcher (`/analytics/attribution`) | Switching `First Touch` / `Last Touch` / `Linear` dynamically updates table | Table metrics updated on model selection with 0 JS/network errors | **PASS** |
| **BUG-03** | Attribution CPA Metric vs Metric Guide | Table CPA matches documented formula `Ad Spend ÷ Won Deals` | *Initial:* Divided by `$leads`. *After fix ([ROASAggregator.php](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/app/Modules/Analytics/Services/ROASAggregator.php#L74)):* `WhatsApp Festive Click-to-Chat` (`1` Won Deal, `₹15,000` spend) shows **`₹15,000.00`**; `Meta Demo Capture Form` (`0` Won Deals) shows **`₹0.00`**; totals `cpa: 60000` | **PASS** |
| **SUB-01** | Subscription & Billing (`/subscription`) | Shows active `Gold Plan`, quotas & `WELCOME20` coupon | Displayed `Gold Plan`, `ACTIVE` badge, `8 / 50` monthly leads, `WELCOME20` | **PASS** |
| **TEAM-01** | Team Members & API Tokens (`/settings/team`) | Lists Acme members; creates, persists & revokes API token | Members verified; created `QA Browser Token ...` (persisted on reload); revoked and removed on reload | **PASS** |
| **CF-01** | Custom Fields Manager (`/settings/custom-fields`) | Lists custom fields (`City Tier`, `Monthly Budget`, `GST Verified`, etc.) | All seeded custom fields rendered cleanly | **PASS** |
| **AUD-01** | Audit Logs (`/audit-logs`) | Displays security & conversion audit trail | Displayed `lead.converted` and `rbac.user_override` entries cleanly | **PASS** |

---

### 6. Multi-Tenancy, RBAC Matrix, Paywall & Superadmin (`8 Passed`)

| ID | Test Case | Expected Result | Observed Result | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TEN-01** | Org Switcher & Tenant Isolation (`admin@acme.local` -> `Nova Retail D2C`) | Shows only Nova data (`Diya Kapoor`), hides Acme data (`Anita Rao`), downgrades role to `Read Only`, blocks `/settings/team` & `/whatsapp/chat` | Switched to `Nova Retail D2C`: `Diya Kapoor` visible, `Anita Rao` absent, `+ Create Lead` hidden, `/settings/team` returned `403`, `/whatsapp/chat` returned `403 WhatsApp API integration is not configured for this organization.` | **PASS** |
| **RBAC-01** | Sales Rep with Per-User Overrides (`rep1@acme.local`) | `reports.view` ALLOW override grants `/reports` (`200`); `tracking_links.create` DENY hides create; `/settings/team` blocked (`403`) | `Reports` menu & `/reports` HTTP 200; `/tracking-links` HTTP 200 without create button; `/settings/team` HTTP 403 | **PASS** |
| **RBAC-02** | Read-Only Auditor (`viewer@acme.local`) | View access allowed (`200`); create buttons hidden; admin settings return `403` | `/leads` HTTP 200 (`+ Create Lead` hidden); `/settings/team` HTTP 403; `/settings/organization` HTTP 403 | **PASS** |
| **RBAC-03** | Custom Role `support_agent` (`support@acme.local`) | WhatsApp Chat allowed (`200`); Deals & Reports blocked (`403`) | `/whatsapp/chat` HTTP 200; `/deals` HTTP 403; `/reports` HTTP 403 | **PASS** |
| **RBAC-04** | Sales Manager (`manager@acme.local`) | Leads & Analytics allowed (`200`); Org-Admin-only Team & Org Settings blocked (`403`) | `/leads` HTTP 200; `/analytics/executive` HTTP 200; `/settings/team` HTTP 403; `/settings/organization` HTTP 403 | **PASS** |
| **PAY-01** | Pending Payment Paywall (`pending@beta.local`) | Redirects CRM routes (`/dashboard`, `/leads`) to `/subscription` with pending payment notice | Post-login and `GET /leads` both redirected to `http://localhost:8000/subscription` showing `PENDING PAYMENT` banner | **PASS** |
| **BUG-02** | Notifications Poll on Pending-Payment `/subscription` | Background `/ajax/notifications` should not error on the billing paywall page | *Initial:* Returned HTTP `402`. *After fix ([EnsureActiveSubscription.php](file:///Users/vinaykumar/Desktop/IMP/CRM/CRM-B2B-B2C/app/Modules/Subscriptions/Middleware/EnsureActiveSubscription.php#L24-L31)):* Background & direct `GET /ajax/notifications` return **HTTP 200** with 0 console/network errors | **PASS** |
| **SA-01** | Platform Superadmin (`superadmin@crm.local`) | Superadmin menus visible; `/organizations` (incl. `Gamma Suspended Corp`), `/superadmin/rbac`, `/superadmin/menus`, and `/coupons` load cleanly | Superadmin sidebar menus visible; `Gamma Suspended Corp` (`suspended`) visible on `/organizations`; `/superadmin/rbac` (`Support Agent` + `Org Admin` matrix), `/superadmin/menus`, and `/coupons` (`WELCOME20`, `FESTIVE500`, `EXPIRED10`) all returned HTTP 200 with 0 JS errors | **PASS** |
