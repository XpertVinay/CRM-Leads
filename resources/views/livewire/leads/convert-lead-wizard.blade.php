<div>
    @if($lead !== null)
        <div class="crm-modal-backdrop open">
            <div class="crm-modal">
                <div class="crm-card-header">
                    <h3 class="crm-card-title">{{ __('Convert :type Lead', ['type' => $lead->type]) }} — {{ $lead->fullName() }}</h3>
                    <button type="button" wire:click="closeWizard" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Close') }}</button>
                </div>

                @if($statusMessage)
                    <div class="crm-alert crm-alert-success">{{ $statusMessage }}</div>
                @endif

                <form wire:submit="convertLead">
                    @if($lead->isB2B())
                        <div class="crm-form-group">
                            <label class="crm-label">{{ __('Existing Account (optional)') }}</label>
                            <select name="account_id" class="crm-select" wire:model="accountId">
                                <option value="">{{ __('— Create or Match by Name —') }}</option>
                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="crm-form-group">
                            <label class="crm-label">{{ __('Account Name') }}</label>
                            <input type="text" name="account_name" class="crm-input" wire:model="accountName">
                            @error('accountName') <div class="crm-error">{{ $message }}</div> @enderror
                        </div>
                    @else
                        <div class="crm-alert crm-alert-warning">
                            {{ __('B2C Mode: Converts to a standalone Contact (no Account).') }}
                        </div>
                    @endif

                    <div class="crm-form-group">
                        <label class="crm-flex">
                            <input type="checkbox" name="create_deal" wire:model.live="createDeal">
                            <span>{{ __('Create Deal upon conversion') }}</span>
                        </label>
                    </div>

                    @if($createDeal)
                        <div class="crm-grid crm-grid-2">
                            <div class="crm-form-group">
                                <label class="crm-label">{{ __('Deal Title') }}</label>
                                <input type="text" name="deal_title" class="crm-input" wire:model="dealTitle">
                            </div>
                            <div class="crm-form-group">
                                <label class="crm-label">{{ __('Deal Amount') }}</label>
                                <input type="number" name="deal_amount" step="0.01" min="0" class="crm-input" wire:model="dealAmount">
                            </div>
                            <div class="crm-form-group">
                                <label class="crm-label">{{ __('Pipeline') }}</label>
                                <select name="pipeline_id" class="crm-select" wire:model.live="pipelineId">
                                    @foreach($pipelines as $pipeline)
                                        <option value="{{ $pipeline->id }}">{{ $pipeline->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif

                    <button type="submit" class="crm-btn crm-btn-primary">{{ __('Confirm Conversion') }}</button>
                </form>
            </div>
        </div>
    @endif
</div>
