@extends('legal.layout')

@section('title', __('Terms of Service'))
@section('meta_description', __('Terms governing use of the :brand CRM workspace.', ['brand' => $legal['brand_name']]))

@section('content')
    <div class="lp-eyebrow">{{ __('Workspace Agreement') }}</div>
    <h1>{{ __('Terms of Service') }}</h1>
    <p class="lp-legal-meta">
        {{ __('Operated by :entity (:domain) · Last updated: :date', [
            'entity' => $legal['legal_entity'],
            'domain' => $legal['domain'],
            'date' => '28 Nov 2026',
        ]) }}
    </p>

    <h2>{{ __('1. Service Scope') }}</h2>
    <p>{{ __(':brand is a lightweight B2B and B2C enquiry, follow-up, and sales pipeline CRM offered by :entity. It does not replace dedicated telecom/SIM auto-dialer systems or statutory GST accounting/e-invoicing software.', ['brand' => $legal['brand_name'], 'entity' => $legal['legal_entity']]) }}</p>

    <h2>{{ __('2. Organization Admin Responsibilities') }}</h2>
    <ul>
        <li>{{ __('Your Organization Admin controls staff seat invitations, role permissions, CSV exports, and subscription approvals.') }}</li>
        <li>{{ __('You must obtain valid customer consent before sending WhatsApp Business API templates or promotional messages, and comply with Meta WhatsApp Business policies and applicable Indian laws.') }}</li>
    </ul>

    <h2>{{ __('3. Monthly Lead Quotas & Auto-Pause Protection') }}</h2>
    <p>{{ __('Each plan includes a fixed monthly lead quota and included user seats. At 80% and 100% usage, Organization Admins receive alerts, and new lead capture pauses automatically at 100% until an Org Admin approves a top-up or upgrades plans.') }}</p>

    <h2>{{ __('4. Fair Use, Security & Account Suspension') }}</h2>
    <p>{{ __('Organizations must not use tracking links, lead forms, or WhatsApp templates for unsolicited spam, unlawful outreach, or unauthorized scraping. :entity may suspend workspaces that violate Meta commerce/messaging rules or abuse shared platform infrastructure.', ['entity' => $legal['legal_entity']]) }}</p>

    <h2>{{ __('5. Support Contact') }}</h2>
    <p>{{ __('Reach our support team at :email (:hours) for workspace assistance.', [
        'email' => $legal['support_email'],
        'hours' => $legal['support_hours'],
    ]) }}</p>
@endsection
