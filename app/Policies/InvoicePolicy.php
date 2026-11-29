<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Invoicing\Models\Invoice;
use App\Modules\Tenancy\Context\TenantContext;

class InvoicePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        $tenant = app(TenantContext::class)->getTenant();

        return $tenant !== null && $user->hasPermissionIn($tenant, 'invoices.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        $tenant = app(TenantContext::class)->getTenant();

        return $tenant !== null
            && (int) $invoice->organization_id === (int) $tenant->id
            && $user->hasPermissionIn($tenant, 'invoices.view');
    }

    public function create(User $user): bool
    {
        $tenant = app(TenantContext::class)->getTenant();

        return $tenant !== null && $user->hasPermissionIn($tenant, 'invoices.create');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        $tenant = app(TenantContext::class)->getTenant();

        return $tenant !== null
            && (int) $invoice->organization_id === (int) $tenant->id
            && $user->hasPermissionIn($tenant, 'invoices.update');
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        $tenant = app(TenantContext::class)->getTenant();

        return $tenant !== null
            && (int) $invoice->organization_id === (int) $tenant->id
            && $user->hasPermissionIn($tenant, 'invoices.delete');
    }
}
