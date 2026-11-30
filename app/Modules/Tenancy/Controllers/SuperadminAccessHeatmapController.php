<?php

namespace App\Modules\Tenancy\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Modules\Tenancy\Models\UserAccessLog;
use App\Modules\Tenancy\Services\UserAccessTrackingService;
use App\Support\Security\CsvSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuperadminAccessHeatmapController extends Controller
{
    private const FILTER_KEYS = [
        'organization_id',
        'user_id',
        'event_type',
        'status',
        'country',
        'city',
        'device_type',
        'os',
        'browser',
        'identifier_type',
        'identifier',
        'date_from',
        'date_to',
    ];

    public function index(Request $request, UserAccessTrackingService $trackingService): View
    {
        $filters = $request->only(self::FILTER_KEYS);
        $organizations = Organization::query()->orderBy('name')->get(['id', 'name', 'slug']);
        $users = User::query()->orderBy('id')->get(['id', 'name', 'email', 'is_superadmin']);
        $filterOptions = $trackingService->filterOptions();
        $initialPayload = $trackingService->buildHeatmapPayload($filters, 50, 1);

        return view('superadmin.access-heatmap', [
            'organizations' => $organizations,
            'users' => $users,
            'eventTypes' => UserAccessLog::EVENT_TYPES,
            'statuses' => UserAccessLog::STATUSES,
            'deviceTypes' => UserAccessLog::DEVICE_TYPES,
            'identifierTypes' => UserAccessLog::IDENTIFIER_TYPES,
            'filterOptions' => $filterOptions,
            'filters' => $filters,
            'initialPayload' => $initialPayload,
        ]);
    }

    public function data(Request $request, UserAccessTrackingService $trackingService): JsonResponse
    {
        $filters = $request->only(self::FILTER_KEYS);
        $perPage = (int) $request->query('per_page', 50);
        $page = (int) $request->query('page', 1);

        $payload = $trackingService->buildHeatmapPayload($filters, $perPage, $page);
        $payload['filters'] = $filters;

        return response()->json($payload);
    }

    public function exportCsv(Request $request, UserAccessTrackingService $trackingService): StreamedResponse
    {
        $filters = $request->only(self::FILTER_KEYS);
        $query = $trackingService->applyFilters(UserAccessLog::query(), $filters)
            ->with(['organization:id,name', 'user:id,name,email'])
            ->orderByDesc('accessed_at')
            ->orderByDesc('id');

        $filename = 'superadmin-access-heatmap-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'ID',
                'Accessed At',
                'User Name',
                'User Email',
                'Role',
                'Organization',
                'Event Type',
                'Auth Method',
                'Status',
                'Country',
                'Country Code',
                'Region',
                'City',
                'IP Address',
                'Device Type',
                'OS',
                'Browser',
                'Identifier Type',
                'Identifier Value',
                'Device Fingerprint',
                'Session ID',
                'Request Path',
            ]);

            $query->chunk(500, function ($rows) use ($handle): void {
                foreach ($rows as $row) {
                    fputcsv($handle, CsvSanitizer::sanitizeRow([
                        $row->id,
                        $row->accessed_at?->format('Y-m-d H:i:s'),
                        $row->user_name ?? $row->user?->name ?? 'Guest',
                        $row->user_email ?? $row->user?->email ?? '',
                        $row->user_role ?? '',
                        $row->organization?->name ?? 'Platform / Global',
                        $row->event_type,
                        $row->auth_method,
                        $row->status,
                        $row->country,
                        $row->country_code,
                        $row->region,
                        $row->city,
                        $row->ip_address,
                        $row->device_type,
                        $row->os,
                        $row->browser,
                        $row->identifier_type,
                        $row->identifier_value,
                        $row->device_fingerprint,
                        $row->session_id,
                        $row->request_path,
                    ]));
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
