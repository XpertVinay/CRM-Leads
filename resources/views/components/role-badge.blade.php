@props([
    'role' => null,
    'label' => null,
])

@if(filled($role))
    @php
        $displayLabel = $label ?? app(\App\Modules\Tenancy\Services\RbacService::class)->getRoleLabel((string) $role);
    @endphp
    <span {{ $attributes->class(['crm-badge', 'crm-badge-' . $role]) }}>{{ __($displayLabel) }}</span>
@endif
