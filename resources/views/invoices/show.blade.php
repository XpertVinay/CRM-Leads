@extends('layouts.crm')

@section('title', $invoice->invoice_number . ' — ' . __('Invoice'))

@section('content')
    <style>
        @media print {
            .crm-sidebar, .crm-topbar, .crm-bottom-nav, .no-print {
                display: none !important;
            }
            .crm-main, .crm-content {
                margin: 0 !important;
                padding: 0 !important;
            }
            .crm-card {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }
        }
    </style>

    <div class="crm-page-header no-print">
        <div>
            <h1 class="crm-page-title">{{ __('Invoice') }} {{ $invoice->invoice_number }}</h1>
            <p class="crm-muted" style="margin:0;">
                {{ ucfirst($invoice->invoice_type) }} {{ __('Invoice') }} ·
                {{ __('Status') }}: <strong>{{ strtoupper($invoice->status) }}</strong>
            </p>
        </div>
        <div class="crm-toolbar">
            <a href="{{ !empty($isSuperadminView) ? route('superadmin.invoices.index') : route('invoices.index') }}"
                class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Back to Invoices') }}</a>
            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm" onclick="window.print()">
                <span class="material-symbols-outlined" style="font-size:16px;">print</span>
                <span>{{ __('Print / Save PDF') }}</span>
            </button>
            @if(!$invoice->isPaid() && $invoice->status !== 'void')
                <button type="button" id="inv-detail-mark-paid" class="crm-btn crm-btn-primary crm-btn-sm"
                    data-url="{{ !empty($isSuperadminView) ? route('ajax.superadmin.invoices.mark-paid', $invoice->id) : route('ajax.invoices.mark-paid', $invoice->id) }}">
                    {{ __('Mark Paid') }}
                </button>
            @endif
            @if($invoice->status !== 'void')
                <button type="button" id="inv-detail-notify" class="crm-btn crm-btn-secondary crm-btn-sm"
                    data-url="{{ !empty($isSuperadminView) ? route('ajax.superadmin.invoices.notify', $invoice->id) : route('ajax.invoices.notify', $invoice->id) }}">
                    {{ __('Send Notification') }}
                </button>
            @endif
        </div>
    </div>

    <div class="crm-card" style="padding:1.75rem; max-width:900px;">
        <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:1.5rem; border-bottom:1px solid #e2e8f0; padding-bottom:1.25rem; margin-bottom:1.25rem;">
            <div>
                <div class="crm-muted" style="font-size:0.75rem; text-transform:uppercase; font-weight:700;">{{ __('From') }}</div>
                <strong style="font-size:1.15rem;">{{ $invoice->seller_name ?: config('app.name', 'RELXCRM') }}</strong>
                @if($invoice->seller_email)
                    <div class="crm-muted" style="font-size:0.85rem;">{{ $invoice->seller_email }}</div>
                @endif
                @if($invoice->gst_number)
                    <div class="crm-muted" style="font-size:0.85rem;">{{ __('GSTIN') }}: {{ $invoice->gst_number }}</div>
                @endif
            </div>
            <div style="text-align:right;">
                <div style="font-size:1.4rem; font-weight:700;">{{ $invoice->invoice_number }}</div>
                <div class="crm-muted" style="font-size:0.85rem;">{{ __('Issue Date') }}: {{ $invoice->issue_date?->format('d M Y') }}</div>
                <div class="crm-muted" style="font-size:0.85rem;">{{ __('Due Date') }}: {{ $invoice->due_date?->format('d M Y') ?? __('On Receipt') }}</div>
                <div style="margin-top:0.4rem;">
                    <span class="crm-badge">{{ strtoupper($invoice->status) }}</span>
                </div>
            </div>
        </div>

        <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:1.25rem; margin-bottom:1.5rem;">
            <div>
                <div class="crm-muted" style="font-size:0.75rem; text-transform:uppercase; font-weight:700;">{{ __('Billed To') }}</div>
                <strong>{{ $invoice->buyer_name }}</strong>
                @if($invoice->buyer_email)
                    <div class="crm-muted" style="font-size:0.85rem;">{{ $invoice->buyer_email }}</div>
                @endif
                @if($invoice->organization)
                    <div class="crm-muted" style="font-size:0.82rem;">{{ __('Workspace') }}: {{ $invoice->organization->name }}</div>
                @endif
            </div>
            @if($invoice->payment_reference || $invoice->paid_at)
                <div style="text-align:right;">
                    <div class="crm-muted" style="font-size:0.75rem; text-transform:uppercase; font-weight:700;">{{ __('Payment Details') }}</div>
                    @if($invoice->payment_reference)
                        <div style="font-size:0.85rem;">{{ __('Ref') }}: <code>{{ $invoice->payment_reference }}</code></div>
                    @endif
                    @if($invoice->paid_at)
                        <div class="crm-muted" style="font-size:0.85rem;">{{ __('Paid At') }}: {{ $invoice->paid_at->format('d M Y, H:i') }} {{ __('UTC') }}</div>
                    @endif
                </div>
            @endif
        </div>

        <div class="crm-table-wrap" style="margin-bottom:1.25rem;">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Description') }}</th>
                        <th style="text-align:right;">{{ __('Qty') }}</th>
                        <th style="text-align:right;">{{ __('Unit Price') }}</th>
                        <th style="text-align:right;">{{ __('Amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(($invoice->line_items ?? []) as $item)
                        <tr>
                            <td>{{ $item['description'] ?? __('Item') }}</td>
                            <td style="text-align:right;">{{ $item['quantity'] ?? 1 }}</td>
                            <td style="text-align:right;">{{ $invoice->formatAmount((int) ($item['unit_price_paise'] ?? 0)) }}</td>
                            <td style="text-align:right;"><strong>{{ $invoice->formatAmount((int) ($item['total_paise'] ?? 0)) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="display:flex; justify-content:flex-end;">
            <div style="min-width:260px; display:grid; gap:0.4rem; font-size:0.9rem;">
                <div style="display:flex; justify-content:space-between;">
                    <span class="crm-muted">{{ __('Subtotal') }}</span>
                    <span>{{ $invoice->formattedSubtotal() }}</span>
                </div>
                @if($invoice->discount_paise > 0)
                    <div style="display:flex; justify-content:space-between;">
                        <span class="crm-muted">{{ __('Discount') }}</span>
                        <span>-{{ $invoice->formattedDiscount() }}</span>
                    </div>
                @endif
                <div style="display:flex; justify-content:space-between;">
                    <span class="crm-muted">{{ $invoice->tax_label }} ({{ number_format((float) $invoice->tax_rate_percent, 2) }}%)</span>
                    <span>{{ $invoice->formattedTax() }}</span>
                </div>
                <div style="display:flex; justify-content:space-between; border-top:1px solid #cbd5e1; padding-top:0.5rem; font-size:1.05rem;">
                    <strong>{{ __('Total') }}</strong>
                    <strong>{{ $invoice->formattedTotal() }}</strong>
                </div>
            </div>
        </div>

        @if($invoice->notes)
            <div style="margin-top:1.5rem; padding-top:1rem; border-top:1px solid #e2e8f0;">
                <div class="crm-muted" style="font-size:0.75rem; text-transform:uppercase; font-weight:700;">{{ __('Notes') }}</div>
                <p style="margin:0.25rem 0 0; font-size:0.88rem;">{{ $invoice->notes }}</p>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            $('#inv-detail-mark-paid').on('click', function () {
                $.ajax({ url: $(this).data('url'), method: 'PATCH' })
                    .done(function () { window.location.reload(); });
            });
            $('#inv-detail-notify').on('click', function () {
                $.post($(this).data('url'))
                    .done(function (resp) { CrmUi.flash(resp.message || window.CRM.t('Notification dispatched.')); });
            });
        });
    </script>
@endpush
