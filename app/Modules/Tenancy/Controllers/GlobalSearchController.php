<?php

namespace App\Modules\Tenancy\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Campaigns\Models\Campaign;
use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Tenancy\Context\TenantContext;
use App\Support\Queries\SqlSearchHelper;
use App\Support\Security\DataEncrypter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $q = trim((string) ($validated['q'] ?? ''));
        if (strlen($q) < 2) {
            return response()->json([
                'data' => [
                    'leads' => [],
                    'contacts' => [],
                    'deals' => [],
                    'campaigns' => [],
                ],
            ]);
        }

        $user = $request->user();
        $tenant = $tenantContext->getTenant();

        $searchLower = Str::lower($q);
        $encrypter = DataEncrypter::instance();
        $emailHash = $encrypter->blindIndex($q, 'email');
        $phoneHash = $encrypter->blindIndex($q, 'phone');
        $phoneTailHash = $encrypter->blindIndex($q, 'phone_tail');

        $leadColumns = ['id', 'lead_reference', 'first_name', 'last_name', 'phone', 'company_name', 'status'];
        $leads = collect();
        if ($user && $user->hasPermissionIn($tenant, 'leads.view')) {
            $exactAndRef = Lead::query()
                ->where(function ($query) use ($q, $emailHash, $phoneHash, $phoneTailHash): void {
                    SqlSearchHelper::applyCaseInsensitiveLike($query, ['lead_reference'], $q);
                    if ($emailHash !== null) {
                        $query->orWhere('email_hash', $emailHash);
                    }
                    if ($phoneHash !== null) {
                        $query->orWhere('phone_hash', $phoneHash);
                    }
                    if ($phoneTailHash !== null) {
                        $query->orWhere('phone_tail_hash', $phoneTailHash);
                    }
                })
                ->orderByDesc('id')
                ->limit(10)
                ->get($leadColumns);

            $recentMatches = Lead::query()
                ->orderByDesc('id')
                ->limit(200)
                ->get($leadColumns)
                ->filter(function (Lead $l) use ($searchLower): bool {
                    foreach ([$l->lead_reference, $l->first_name, $l->last_name, $l->phone, $l->company_name] as $val) {
                        if (is_string($val) && $val !== '' && Str::contains(Str::lower($val), $searchLower)) {
                            return true;
                        }
                    }

                    return false;
                });

            $leads = $exactAndRef->concat($recentMatches)
                ->unique('id')
                ->take(5)
                ->values()
                ->map(fn (Lead $l) => [
                    'id' => $l->id,
                    'title' => trim(($l->lead_reference ? '[' . $l->lead_reference . '] ' : '') . $l->fullName()),
                    'subtitle' => $l->phone ?: $l->status,
                    'url' => route('leads.show', $l),
                ]);
        }

        $contactColumns = ['id', 'first_name', 'last_name', 'email', 'phone'];
        $contacts = collect();
        if ($user && $user->hasPermissionIn($tenant, 'contacts.view')) {
            $exactContacts = ($emailHash !== null || $phoneHash !== null)
                ? Contact::query()
                    ->where(function ($query) use ($emailHash, $phoneHash): void {
                        if ($emailHash !== null) {
                            $query->where('email_hash', $emailHash);
                        }
                        if ($phoneHash !== null) {
                            $query->orWhere('phone_hash', $phoneHash);
                        }
                    })
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get($contactColumns)
                : collect();

            $recentContacts = Contact::query()
                ->orderByDesc('id')
                ->limit(200)
                ->get($contactColumns)
                ->filter(function (Contact $c) use ($searchLower): bool {
                    foreach ([$c->first_name, $c->last_name, $c->email, $c->phone] as $val) {
                        if (is_string($val) && $val !== '' && Str::contains(Str::lower($val), $searchLower)) {
                            return true;
                        }
                    }

                    return false;
                });

            $contacts = $exactContacts->concat($recentContacts)
                ->unique('id')
                ->take(5)
                ->values()
                ->map(fn (Contact $c) => [
                    'id' => $c->id,
                    'title' => trim($c->first_name . ' ' . ($c->last_name ?? '')),
                    'subtitle' => $c->email ?? '',
                    'url' => route('contacts.show', $c),
                ]);
        }

        $deals = $user && $user->hasPermissionIn($tenant, 'deals.view')
            ? SqlSearchHelper::applyCaseInsensitiveLike(
                Deal::query(),
                ['title'],
                $q,
            )
                ->limit(5)
                ->get(['id', 'title', 'amount', 'currency'])
                ->map(fn (Deal $d) => [
                    'id' => $d->id,
                    'title' => $d->title,
                    'subtitle' => $d->currency . ' ' . number_format((float) $d->amount, 2),
                    'url' => route('deals.show', $d),
                ])
            : collect();

        $campaigns = $user && $user->hasPermissionIn($tenant, 'campaigns.view')
            ? SqlSearchHelper::applyCaseInsensitiveLike(
                Campaign::query(),
                ['name'],
                $q,
            )
                ->limit(5)
                ->get(['id', 'name', 'platform', 'status'])
                ->map(fn (Campaign $c) => [
                    'id' => $c->id,
                    'title' => $c->name,
                    'subtitle' => $c->platform . ' · ' . $c->status,
                    'url' => route('campaigns.show', $c),
                ])
            : collect();

        return response()->json([
            'data' => [
                'leads' => $leads,
                'contacts' => $contacts,
                'deals' => $deals,
                'campaigns' => $campaigns,
            ],
        ]);
    }
}
