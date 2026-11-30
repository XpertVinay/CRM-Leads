<?php

namespace App\Modules\Leads\Livewire;

use App\Modules\Leads\Models\Lead;
use App\Support\Queries\SqlSearchHelper;
use App\Support\Security\DataEncrypter;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class LeadInboxTable extends Component
{
    use AuthorizesRequests, WithPagination;

    public function paginationView(): string
    {
        return 'pagination.livewire-crm';
    }

    public string $search = '';

    public string $typeFilter = '';

    public string $statusFilter = '';

    public ?string $statusMessage = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    #[On('lead-updated')]
    #[On('lead-converted')]
    public function refreshList(): void
    {
        // Trigger re-render
    }

    public function openLead(int $leadId): void
    {
        $lead = Lead::query()->findOrFail($leadId);
        $this->authorize('view', $lead);

        $this->dispatch('open-lead-detail', leadId: $leadId);
    }

    public function openConvert(int $leadId): void
    {
        $lead = Lead::query()->findOrFail($leadId);
        $this->authorize('convert', $lead);

        $this->dispatch('open-convert-lead', leadId: $leadId);
    }

    public function deleteLead(int $leadId): void
    {
        $lead = Lead::query()->findOrFail($leadId);
        $this->authorize('delete', $lead);

        $lead->delete();
        $this->statusMessage = 'Lead deleted.';
    }

    public function render(): View
    {
        $this->authorize('viewAny', Lead::class);

        $query = Lead::query()
            ->with('assignedUser:id,name')
            ->orderByDesc('id');

        if ($this->typeFilter !== '' && in_array($this->typeFilter, Lead::TYPES, true)) {
            $query->where('type', $this->typeFilter);
        }

        if ($this->statusFilter !== '' && in_array($this->statusFilter, Lead::STATUSES, true)) {
            $query->where('status', $this->statusFilter);
        }

        $rawSearch = trim($this->search);
        $searchTerm = Str::lower($rawSearch);
        $perPage = 25;

        if ($searchTerm !== '') {
            $encrypter = DataEncrypter::instance();
            $emailHash = $encrypter->blindIndex($rawSearch, 'email');
            $phoneHash = $encrypter->blindIndex($rawSearch, 'phone');
            $phoneTailHash = $encrypter->blindIndex($rawSearch, 'phone_tail');

            $exactAndRef = (clone $query)
                ->where(function ($sub) use ($rawSearch, $emailHash, $phoneHash, $phoneTailHash): void {
                    SqlSearchHelper::applyCaseInsensitiveLike($sub, ['lead_reference'], $rawSearch);
                    if ($emailHash !== null) {
                        $sub->orWhere('email_hash', $emailHash);
                    }
                    if ($phoneHash !== null) {
                        $sub->orWhere('phone_hash', $phoneHash);
                    }
                    if ($phoneTailHash !== null) {
                        $sub->orWhere('phone_tail_hash', $phoneTailHash);
                    }
                })
                ->limit(100)
                ->get();

            $recentMatches = (clone $query)
                ->limit(300)
                ->get()
                ->filter(function (Lead $lead) use ($searchTerm): bool {
                    foreach ([
                        $lead->lead_reference,
                        $lead->first_name,
                        $lead->last_name,
                        $lead->email,
                        $lead->phone,
                        $lead->company_name,
                        $lead->location,
                    ] as $value) {
                        if (is_string($value) && $value !== '' && Str::contains(Str::lower($value), $searchTerm)) {
                            return true;
                        }
                    }

                    return false;
                });

            $filtered = $exactAndRef->concat($recentMatches)->unique('id')->values();
            $page = $this->getPage();
            $leads = new LengthAwarePaginator(
                $filtered->forPage($page, $perPage)->values(),
                $filtered->count(),
                $perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()],
            );
        } else {
            $leads = $query->paginate($perPage);
        }

        return view('livewire.leads.lead-inbox-table', [
            'leads' => $leads,
            'types' => Lead::TYPES,
            'statuses' => Lead::STATUSES,
        ]);
    }
}
