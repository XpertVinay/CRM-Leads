@extends('legal.layout')

@section('title', __('Privacy Policy'))
@section('meta_description', __('How :brand protects tenant workspace and customer lead data.', ['brand' => $legal['brand_name']]))

@section('content')
    <div class="lp-eyebrow">{{ __('Trust & Data Isolation') }}</div>
    <h1>{{ __('Privacy Policy') }}</h1>
    <p class="lp-legal-meta">
        {{ __('Operated by :entity (:domain) · Last updated: :date', [
            'entity' => $legal['legal_entity'],
            'domain' => $legal['domain'],
            'date' => '28 Nov 2026',
        ]) }}
    </p>

    <h2>{{ __('1. Multi-Tenant Data Ownership & Isolation') }}</h2>
    <p>{{ __('Your organization retains 100% ownership of all leads, contacts, accounts, deals, call notes, and WhatsApp conversation logs stored inside :brand. Each organization workspace is strictly tenant-isolated and accessible only to team members invited and authorized by your Organization Admin.', ['brand' => $legal['brand_name']]) }}</p>

    <h2>{{ __('2. Information We Collect') }}</h2>
    <ul>
        <li>{{ __('Workspace & Account Details: Name, work email, phone number, organization name, optional GSTIN/registration identifier, timezone, and currency.') }}</li>
        <li>{{ __('CRM Records & Attribution Data: Enquiry submissions from your tracking links or forms, UTM parameters, follow-up reminders, and deal pipeline history.') }}</li>
        <li>{{ __('Billing Metadata: Subscription plan status, Razorpay subscription/payment identifiers, and audit logs. Card/UPI credentials are processed directly by Razorpay and never stored on :brand servers.', ['brand' => $legal['brand_name']]) }}</li>
    </ul>

    <h2>{{ __('3. Encryption, Audit Trails & GDPR / Data Export Rights') }}</h2>
    <p>{{ __('Sensitive contact fields (such as emails and phone numbers) are encrypted at rest with blind-index search support, and organization actions are recorded in audit logs. Org Admins can export lead and contact records as CSV anytime or trigger contact anonymization where permitted.') }}</p>

    <h2>{{ __('4. Cookies, Tracking Links & Anonymized Click Analytics') }}</h2>
    <p>{{ __('We store an essential locale cookie (crm_locale) and authenticated session cookie to preserve your preferred language and active workspace. Public tracking links (/l/{code} and /go/{slug}) log campaign attribution metadata and anonymize visitor IP addresses according to your organization privacy settings.') }}</p>

    <h2>{{ __('5. Data Retention & Grievance / Privacy Requests') }}</h2>
    <p>{{ __('In line with applicable Indian data protection principles (including the Digital Personal Data Protection Act) and GDPR data-subject rights, workspace owners can export or anonymize customer PII at any time. For privacy questions, grievance redressal, or account deletion requests, contact :email during support hours (:hours).', [
        'email' => $legal['support_email'],
        'hours' => $legal['support_hours'],
    ]) }}</p>
@endsection
