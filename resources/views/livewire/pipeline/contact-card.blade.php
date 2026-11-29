<div>
    @if($contact)
        <div class="crm-card">
            <h3>{{ $contact->fullName() }}</h3>
            <dl class="crm-dl">
                <dt>{{ __('Email') }}</dt><dd>{{ $contact->email ?? '—' }}</dd>
                <dt>{{ __('Phone') }}</dt><dd>{{ $contact->phone ?? '—' }}</dd>
                <dt>{{ __('Job Title') }}</dt><dd>{{ $contact->job_title ?? '—' }}</dd>
                <dt>{{ __('Preferred Channel') }}</dt><dd>{{ $contact->preferred_channel ?? 'email' }}</dd>
                @if($contact->account)
                    <dt>{{ __('Account') }}</dt><dd>{{ $contact->account->name }}</dd>
                @endif
            </dl>

            @if($contact->deals->isNotEmpty())
                <h4>{{ __('Deals') }}</h4>
                @foreach($contact->deals as $deal)
                    <div class="crm-list-item">
                        <span>{{ $deal->title }}</span>
                        <span class="crm-badge crm-badge-{{ $deal->pipelineStage?->category ?? 'open' }}">
                            {{ $deal->pipelineStage?->name ?? __('N/A') }}
                        </span>
                    </div>
                @endforeach
            @endif
        </div>
    @else
        <p class="crm-muted">{{ __('Select a contact to view details.') }}</p>
    @endif
</div>
