<div>
    @if($organizations->isNotEmpty())
        <select id="org-switcher-select" class="crm-select crm-org-switcher-select"
            wire:change="switchOrganization($event.target.value)" aria-label="Switch Organization">
            @foreach($organizations as $org)
                <option value="{{ $org->id }}" {{ (int) $activeOrganizationId === (int) $org->id ? 'selected' : '' }}>
                    {{ $org->name }}
                </option>
            @endforeach
        </select>
    @endif
</div>