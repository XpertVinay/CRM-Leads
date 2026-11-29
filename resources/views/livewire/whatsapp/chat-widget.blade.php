<div class="crm-chat-layout">
    <div class="crm-card" style="margin-bottom:0;">
        <h3 style="margin-top:0;">{{ __('Conversations') }}</h3>
        <div style="max-height:360px; overflow-y:auto;">
            @forelse($conversations as $conv)
                <div class="crm-list-item" style="cursor:pointer;" wire:click="selectConversation({{ $conv->id }})">
                    <div style="min-width:0;">
                        <strong>{{ $conv->contact?->fullName() ?? $conv->customer_phone }}</strong>
                        <div class="crm-muted">{{ $conv->customer_phone }}</div>
                    </div>
                    <span class="crm-badge {{ $conv->isWindowActive() ? 'crm-badge-active' : 'crm-badge-warning' }}">
                        {{ $conv->isWindowActive() ? __('24h Open') : __('Template Only') }}
                    </span>
                </div>
            @empty
                <p class="crm-muted">{{ __('No conversations yet.') }}</p>
            @endforelse
        </div>
    </div>

    <div class="crm-card" style="margin-bottom:0;">
        @if($activeConversation)
            <div class="crm-card-header">
                <div style="min-width:0;">
                    <strong>{{ $activeConversation->contact?->fullName() ?? $activeConversation->customer_phone }}</strong>
                    <span class="crm-muted">{{ $activeConversation->customer_phone }}</span>
                </div>
                <span class="crm-badge {{ $activeConversation->isWindowActive() ? 'crm-badge-active' : 'crm-badge-warning' }}">
                    {{ $activeConversation->isWindowActive() ? __('24h Window Active') : __('24h Window Expired') }}
                </span>
            </div>

            <div style="max-height:360px; overflow-y:auto; margin-bottom:1rem;">
                @foreach($activeConversation->messages as $msg)
                    <div style="margin-bottom:0.6rem; text-align: {{ $msg->direction === 'outbound' ? 'right' : 'left' }};">
                        <div class="crm-chat-bubble" style="background: {{ $msg->direction === 'outbound' ? '#dbeafe' : '#f3f4f6' }};">
                            <div>{{ $msg->body }}</div>
                            <div class="crm-muted" style="font-size:0.7rem;">
                                {{ $msg->message_type }} &middot; {{ $msg->status }}
                                @if($msg->is_coexistence_echo) &middot; {{ __('Mobile App Echo') }} @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($activeConversation->isWindowActive())
                <form wire:submit.prevent="sendText" class="crm-flex">
                    <input type="text" name="message_body" wire:model="messageBody" class="crm-input" placeholder="{{ __('Type a message...') }}" aria-label="{{ __('Message') }}" required style="flex:1;">
                    <button type="submit" class="crm-btn crm-btn-primary">{{ __('Send') }}</button>
                </form>
            @else
                <div class="crm-alert crm-alert-warning">
                    {{ __('24-hour window expired. Select an approved template to message this contact.') }}
                </div>
                <form wire:submit.prevent="sendTemplate" class="crm-flex">
                    <select name="selected_template_id" wire:model="selectedTemplateId" class="crm-select" aria-label="{{ __('Approved Template') }}" required style="flex:1;">
                        <option value="">{{ __('-- Select Approved Template --') }}</option>
                        @foreach($approvedTemplates as $tpl)
                            <option value="{{ $tpl->id }}">{{ $tpl->name }} ({{ $tpl->language }})</option>
                        @endforeach
                    </select>
                    <button type="submit" class="crm-btn crm-btn-primary">{{ __('Send Template') }}</button>
                </form>
            @endif
        @else
            <p class="crm-muted">{{ __('Select a conversation to view messages.') }}</p>
        @endif
    </div>
</div>
