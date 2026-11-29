<div>
    @if($lead !== null)
        <div class="crm-modal-backdrop open">
            <div class="crm-modal" style="max-width:720px;">
                <div class="crm-card-header">
                    <h3 class="crm-card-title">Lead Detail — {{ $lead->fullName() }} ({{ $lead->type }})</h3>
                    <div class="crm-flex" style="gap:0.5rem;">
                        <a href="{{ route('leads.show', $lead) }}" class="crm-btn crm-btn-secondary crm-btn-sm">Full View</a>
                        <button type="button" wire:click="closeModal" class="crm-btn crm-btn-secondary crm-btn-sm">Close</button>
                    </div>
                </div>

                @if($statusMessage)
                    <div class="crm-alert crm-alert-success">{{ $statusMessage }}</div>
                @endif

                <form wire:submit="saveLead">
                    <div class="crm-grid crm-grid-2">
                        <div class="crm-form-group">
                            <label class="crm-label">First Name</label>
                            <input type="text" class="crm-input" wire:model="firstName">
                            @error('firstName') <div class="crm-error">{{ $message }}</div> @enderror
                        </div>
                        <div class="crm-form-group">
                            <label class="crm-label">Last Name</label>
                            <input type="text" class="crm-input" wire:model="lastName">
                        </div>
                        <div class="crm-form-group">
                            <label class="crm-label">Email</label>
                            <input type="email" class="crm-input" wire:model="email">
                        </div>
                        <div class="crm-form-group">
                            <label class="crm-label">Phone</label>
                            <input type="text" class="crm-input" wire:model="phone">
                        </div>
                        @if($lead->isB2B())
                            <div class="crm-form-group">
                                <label class="crm-label">Company Name</label>
                                <input type="text" class="crm-input" wire:model="companyName">
                                @error('companyName') <div class="crm-error">{{ $message }}</div> @enderror
                            </div>
                            <div class="crm-form-group">
                                <label class="crm-label">Job Title</label>
                                <input type="text" class="crm-input" wire:model="jobTitle">
                            </div>
                        @else
                            <div class="crm-form-group">
                                <label class="crm-label">Location</label>
                                <input type="text" class="crm-input" wire:model="location">
                            </div>
                        @endif
                        <div class="crm-form-group">
                            <label class="crm-label">Status</label>
                            <select class="crm-select" wire:model="status">
                                <option value="new">New</option>
                                <option value="contacted">Contacted</option>
                                <option value="qualified">Qualified</option>
                                <option value="unqualified">Unqualified</option>
                            </select>
                        </div>
                    </div>

                    @can('update', $lead)
                        @if(! $lead->isConverted())
                            <button type="submit" class="crm-btn crm-btn-primary">Save Changes</button>
                        @endif
                    @endcan
                </form>

                <hr style="border:0;border-top:1px solid var(--crm-ghost-border);margin:1.25rem 0;">

                <div>
                    <div class="crm-between" style="margin-bottom:0.5rem;">
                        <div>
                            <h4 class="crm-card-title" style="margin:0;">Messages — WhatsApp Discussion &amp; Deal Brief</h4>
                            <p class="crm-muted" style="margin:0.2rem 0 0;font-size:0.82rem;">
                                Note WhatsApp discussions to track lead progress and deal closure.
                            </p>
                        </div>
                        <span class="crm-badge">{{ $messages->count() }}</span>
                    </div>

                    @if($messageStatus)
                        <div class="crm-alert crm-alert-success">{{ $messageStatus }}</div>
                    @endif

                    @can('update', $lead)
                        <form wire:submit="addMessage" class="crm-mb-2">
                            <div class="crm-grid crm-grid-2">
                                <div class="crm-form-group">
                                    <label class="crm-label">Channel</label>
                                    <select class="crm-select" wire:model="messageChannel">
                                        @foreach($messageChannels as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('messageChannel') <div class="crm-error">{{ $message }}</div> @enderror
                                </div>
                                <div class="crm-form-group">
                                    <label class="crm-label">Brief Type</label>
                                    <select class="crm-select" wire:model="messageBriefType">
                                        @foreach($briefTypes as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('messageBriefType') <div class="crm-error">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="crm-form-group">
                                <label class="crm-label">Discussion Note / Message</label>
                                <textarea class="crm-textarea" rows="3" wire:model="messageBody" placeholder="Summarize WhatsApp discussion, lead progress, or deal closure brief..."></textarea>
                                @error('messageBody') <div class="crm-error">{{ $message }}</div> @enderror
                            </div>
                            <button type="submit" class="crm-btn crm-btn-primary crm-btn-sm">Save Message</button>
                        </form>
                    @endcan

                    <div style="display:flex;flex-direction:column;gap:0.5rem;">
                        @forelse($messages as $msg)
                            @php
                                $chKey = $msg->metadata['channel'] ?? ($msg->action === 'whatsapp' ? 'whatsapp' : 'other');
                                $btKey = $msg->metadata['brief_type'] ?? 'general';
                                $chLabel = $messageChannels[$chKey] ?? ucfirst((string) $chKey);
                                $btLabel = $briefTypes[$btKey] ?? ucfirst(str_replace('_', ' ', (string) $btKey));
                            @endphp
                            <div class="crm-list-item" style="flex-direction:column;align-items:stretch;background:var(--crm-surface-low);padding:0.75rem;">
                                <div class="crm-between" style="gap:0.5rem;flex-wrap:wrap;">
                                    <div class="crm-flex" style="gap:0.4rem;flex-wrap:wrap;">
                                        <span class="crm-badge {{ $chKey === 'whatsapp' ? 'crm-badge-active' : '' }}">{{ $chLabel }}</span>
                                        <span class="crm-badge {{ $btKey === 'deal_closure' ? 'crm-badge-won' : ($btKey === 'lead_progress' ? 'crm-badge-open' : '') }}">{{ $btLabel }}</span>
                                        <span class="crm-muted" style="font-size:0.78rem;">
                                            {{ $msg->user?->name ?? 'System' }} &middot; {{ $msg->created_at?->format('M j, Y H:i') }}
                                        </span>
                                    </div>
                                    @can('update', $lead)
                                        <button type="button" wire:click="deleteMessage({{ $msg->id }})" class="crm-btn crm-btn-secondary crm-btn-sm" style="min-height:26px;padding:0.15rem 0.5rem;font-size:0.74rem;">Delete</button>
                                    @endcan
                                </div>
                                <div style="white-space:pre-wrap;font-size:0.875rem;margin-top:0.35rem;">{{ $msg->description }}</div>
                            </div>
                        @empty
                            <p class="crm-muted" style="margin:0;">No discussion messages recorded yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
