@extends('layouts.crm')

@section('title', $lead->fullName().' — Lead Detail')

@section('content')
    <div class="crm-between crm-mb-2">
        <div>
            <h1 class="crm-page-title">{{ $lead->fullName() }}</h1>
            <p class="crm-muted">
                <span class="crm-badge {{ $lead->isB2B() ? 'crm-badge-b2b' : 'crm-badge-b2c' }}">{{ $lead->type }}</span>
                <span class="crm-badge">{{ ucfirst($lead->status) }}</span>
                Source: {{ $lead->source }}
            </p>
        </div>
        <a href="{{ route('leads.index') }}" class="crm-btn crm-btn-secondary">Back to Leads</a>
    </div>

    <div class="crm-grid crm-grid-2">
        <div class="crm-card">
            <div class="crm-card-header">
                <h2 class="crm-card-title">Lead Profile</h2>
            </div>
            <p><strong>Email:</strong> {{ $lead->email ?: '—' }}</p>
            <p><strong>Phone:</strong> {{ $lead->phone ?: '—' }}</p>
            @if($lead->isB2B())
                <p><strong>Company:</strong> {{ $lead->company_name ?: '—' }}</p>
                <p><strong>Job Title:</strong> {{ $lead->job_title ?: '—' }}</p>
                <p><strong>Employees:</strong> {{ $lead->employee_count ?: '—' }}</p>
            @else
                <p><strong>Location:</strong> {{ $lead->location ?: '—' }}</p>
            @endif
            <p><strong>Assigned Owner:</strong> {{ $lead->assignedUser?->name ?? 'Unassigned' }}</p>

            @if(! empty($lead->custom_fields))
                <h3 class="crm-card-title crm-mt-2">Custom Fields</h3>
                @foreach($lead->custom_fields as $key => $val)
                    <p><strong>{{ $key }}:</strong> {{ is_array($val) ? implode(', ', $val) : (is_bool($val) ? ($val ? 'Yes' : 'No') : $val) }}</p>
                @endforeach
            @endif
        </div>

        <div class="crm-card">
            <div class="crm-card-header">
                <h2 class="crm-card-title">Conversion &amp; Attribution</h2>
            </div>
            @if($lead->isConverted())
                <div class="crm-alert crm-alert-success">
                    Converted on {{ $lead->converted_at?->toDateTimeString() }}.
                </div>
                @if($lead->convertedAccount)
                    <p><strong>Account:</strong> {{ $lead->convertedAccount->name }}</p>
                @endif
                @if($lead->convertedContact)
                    <p><strong>Contact:</strong> {{ $lead->convertedContact->fullName() }}</p>
                @endif
                @if($lead->convertedDeal)
                    <p><strong>Deal:</strong> {{ $lead->convertedDeal->title }} ({{ $lead->convertedDeal->currency }} {{ $lead->convertedDeal->amount }})</p>
                @endif
            @else
                @can('convert', $lead)
                    <form id="js-convert-lead-form">
                        @if($lead->isB2B())
                            <div class="crm-form-group">
                                <label class="crm-label" for="conv_account_name">Account Name</label>
                                <input id="conv_account_name" class="crm-input" type="text" name="account_name" value="{{ $lead->company_name }}">
                            </div>
                        @endif
                        <div class="crm-form-group">
                            <label class="crm-flex">
                                <input type="checkbox" name="create_deal" value="1" checked>
                                <span>Create Deal</span>
                            </label>
                        </div>
                        <div class="crm-form-group">
                            <label class="crm-label" for="conv_deal_title">Deal Title</label>
                            <input id="conv_deal_title" class="crm-input" type="text" name="deal_title" value="{{ $lead->isB2B() && $lead->company_name ? $lead->company_name.' — '.$lead->fullName() : $lead->fullName() }}">
                        </div>
                        <div class="crm-form-group">
                            <label class="crm-label" for="conv_deal_amount">Deal Amount</label>
                            <input id="conv_deal_amount" class="crm-input" type="number" step="0.01" min="0" name="deal_amount" value="0">
                        </div>
                        <button type="submit" class="crm-btn crm-btn-primary">Convert Lead</button>
                    </form>
                    <div id="js-convert-result" class="crm-mt-1"></div>
                @endcan
            @endif

            <h3 class="crm-card-title crm-mt-2">Touchpoint Journey</h3>
            @forelse($lead->touchpoints as $tp)
                <p class="crm-muted">
                    <strong>{{ $tp->event_milestone }}</strong> — {{ $tp->trackingLink?->name ?? 'Direct' }} ({{ $tp->occurred_at?->toDateTimeString() }})
                </p>
            @empty
                <p class="crm-muted">No tracking link touchpoints recorded for this lead.</p>
            @endforelse
        </div>
    </div>

    <div class="crm-card" style="margin-top: 1rem;">
        <div class="crm-card-header">
            <div>
                <h2 class="crm-card-title">Messages — WhatsApp Discussion &amp; Deal Brief</h2>
                <p class="crm-muted" style="margin:0.2rem 0 0;font-size:0.85rem;">
                    Keep a note of WhatsApp discussions to track lead progress and deal closure.
                </p>
            </div>
            <span id="js-lead-messages-count" class="crm-badge">{{ $messages->count() }}</span>
        </div>

        @can('update', $lead)
            <form id="js-lead-message-form" class="crm-mb-2">
                <div class="crm-grid crm-grid-2">
                    <div class="crm-form-group">
                        <label class="crm-label" for="lead_msg_channel">Channel</label>
                        <select id="lead_msg_channel" class="crm-select" name="channel">
                            @foreach($messageChannels as $key => $label)
                                <option value="{{ $key }}" @selected($key === 'whatsapp')>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="lead_msg_brief_type">Brief Type</label>
                        <select id="lead_msg_brief_type" class="crm-select" name="brief_type">
                            @foreach($briefTypes as $key => $label)
                                <option value="{{ $key }}" @selected($key === 'lead_progress')>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="lead_msg_body">Message / Discussion Note</label>
                    <textarea id="lead_msg_body" class="crm-textarea" name="message" rows="3" maxlength="5000" required placeholder="Note the WhatsApp discussion, client requirements, lead progress, or deal closure brief..."></textarea>
                </div>
                <div id="js-lead-message-result" class="crm-mb-1"></div>
                <button type="submit" class="crm-btn crm-btn-primary">Save Message</button>
            </form>
        @endcan

        <div id="js-lead-messages-list" style="display:flex;flex-direction:column;gap:0.6rem;">
            @forelse($messages as $msg)
                @php
                    $chKey = $msg->metadata['channel'] ?? ($msg->action === 'whatsapp' ? 'whatsapp' : 'other');
                    $btKey = $msg->metadata['brief_type'] ?? 'general';
                    $chLabel = $messageChannels[$chKey] ?? ucfirst((string) $chKey);
                    $btLabel = $briefTypes[$btKey] ?? ucfirst(str_replace('_', ' ', (string) $btKey));
                @endphp
                <div class="crm-list-item" data-message-id="{{ $msg->id }}" style="flex-direction:column;align-items:stretch;background:var(--crm-surface-low);padding:0.85rem;">
                    <div class="crm-between" style="gap:0.5rem;flex-wrap:wrap;">
                        <div class="crm-flex" style="gap:0.4rem;flex-wrap:wrap;">
                            <span class="crm-badge {{ $chKey === 'whatsapp' ? 'crm-badge-active' : '' }}">{{ $chLabel }}</span>
                            <span class="crm-badge {{ $btKey === 'deal_closure' ? 'crm-badge-won' : ($btKey === 'lead_progress' ? 'crm-badge-open' : '') }}">{{ $btLabel }}</span>
                            <span class="crm-muted" style="font-size:0.8rem;">
                                {{ $msg->user?->name ?? 'System' }} &middot; {{ $msg->created_at?->format('M j, Y H:i') }}
                            </span>
                        </div>
                        @can('update', $lead)
                            <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm js-delete-lead-message" data-id="{{ $msg->id }}">Delete</button>
                        @endcan
                    </div>
                    <div style="white-space:pre-wrap;margin-top:0.45rem;">{{ $msg->description }}</div>
                </div>
            @empty
                <p class="crm-muted" style="margin:0;">No discussion messages recorded yet.</p>
            @endforelse
        </div>
    </div>

    <div class="crm-card" style="margin-top: 1rem;">
        <h2 class="crm-card-title">Activity Timeline</h2>
        <div id="activity-timeline" data-type="lead" data-id="{{ $lead->id }}"></div>
    </div>
@endsection

@push('scripts')
<script>
$(function () {
    var leadId = {{ (int) $lead->id }};
    var canUpdateLead = @json(auth()->user()?->can('update', $lead) ?? false);
    var channelLabels = @json($messageChannels);
    var briefTypeLabels = @json($briefTypes);

    function renderLeadMessages(items) {
        var esc = window.CRM.escapeHtml;
        $('#js-lead-messages-count').text(items.length);
        if (!items.length) {
            $('#js-lead-messages-list').html('<p class="crm-muted" style="margin:0;">No discussion messages recorded yet.</p>');
            return;
        }

        var html = items.map(function (msg) {
            var meta = msg.metadata || {};
            var chKey = meta.channel || (msg.action === 'whatsapp' ? 'whatsapp' : 'other');
            var btKey = meta.brief_type || 'general';
            var chLabel = channelLabels[chKey] || chKey;
            var btLabel = briefTypeLabels[btKey] || btKey;
            var chClass = chKey === 'whatsapp' ? 'crm-badge-active' : '';
            var btClass = btKey === 'deal_closure' ? 'crm-badge-won' : (btKey === 'lead_progress' ? 'crm-badge-open' : '');
            var actor = msg.user ? msg.user.name : 'System';
            var ts = msg.created_at ? new Date(msg.created_at).toLocaleString() : '';
            var delBtn = canUpdateLead
                ? '<button type="button" class="crm-btn crm-btn-secondary crm-btn-sm js-delete-lead-message" data-id="' + msg.id + '">Delete</button>'
                : '';

            return '<div class="crm-list-item" data-message-id="' + msg.id + '" style="flex-direction:column;align-items:stretch;background:var(--crm-surface-low);padding:0.85rem;">' +
                '<div class="crm-between" style="gap:0.5rem;flex-wrap:wrap;">' +
                    '<div class="crm-flex" style="gap:0.4rem;flex-wrap:wrap;">' +
                        '<span class="crm-badge ' + chClass + '">' + esc(chLabel) + '</span>' +
                        '<span class="crm-badge ' + btClass + '">' + esc(btLabel) + '</span>' +
                        '<span class="crm-muted" style="font-size:0.8rem;">' + esc(actor) + ' &middot; ' + esc(ts) + '</span>' +
                    '</div>' +
                    delBtn +
                '</div>' +
                '<div style="white-space:pre-wrap;margin-top:0.45rem;">' + esc(msg.description || '') + '</div>' +
            '</div>';
        }).join('');

        $('#js-lead-messages-list').html(html);
    }

    function reloadLeadMessages() {
        $.get('/ajax/leads/' + leadId + '/messages', function (resp) {
            renderLeadMessages(resp.data || []);
        });
        window.CRM.loadTimeline('#activity-timeline');
    }

    $('#js-convert-lead-form').on('submit', function (e) {
        e.preventDefault();
        $.post('/ajax/leads/' + leadId + '/convert', $(this).serialize())
            .done(function () { window.location.reload(); })
            .fail(function (xhr) { window.CrmUi.renderErrors($('#js-convert-result'), xhr); });
    });

    $('#js-lead-message-form').on('submit', function (e) {
        e.preventDefault();
        $('#js-lead-message-result').empty();
        $.post('/ajax/leads/' + leadId + '/messages', $(this).serialize())
            .done(function () {
                $('#lead_msg_body').val('');
                window.CrmUi.flash('Lead message note saved.');
                reloadLeadMessages();
            })
            .fail(function (xhr) { window.CrmUi.renderErrors($('#js-lead-message-result'), xhr); });
    });

    $(document).on('click', '.js-delete-lead-message', function () {
        var msgId = $(this).data('id');
        $.ajax({
            url: '/ajax/leads/' + leadId + '/messages/' + msgId,
            method: 'DELETE'
        }).done(function () {
            window.CrmUi.flash('Lead message note deleted.');
            reloadLeadMessages();
        }).fail(function (xhr) {
            window.CrmUi.renderErrors($('#js-lead-message-result'), xhr);
        });
    });

    window.CRM.loadTimeline('#activity-timeline');
});
</script>
@endpush
