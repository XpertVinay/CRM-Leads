<?php

namespace App\Modules\Tenancy\Services;

use App\Models\User;
use App\Modules\Tenancy\Models\UserAccessLog;
use App\Support\Queries\SqlSearchHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use DevlupSoft\GeoIpAdapter\Adapters\GeoIpResolverAdapter;
use DevlupSoft\GeoIpAdapter\Contracts\GeoIpResolverInterface;
use DevlupSoft\UaAdapter\Adapters\UaDetectorAdapter;
use DevlupSoft\UaAdapter\Contracts\UserAgentParserInterface;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserAccessTrackingService
{
    private GeoIpResolverInterface $geoIpResolver;

    private UserAgentParserInterface $userAgentParser;

    public function __construct(
        ?GeoIpResolverInterface $geoIpResolver = null,
        ?UserAgentParserInterface $userAgentParser = null,
    ) {
        $this->geoIpResolver = $geoIpResolver
            ?? (app()->bound(GeoIpResolverInterface::class)
                ? app(GeoIpResolverInterface::class)
                : new GeoIpResolverAdapter());

        $this->userAgentParser = $userAgentParser
            ?? (app()->bound(UserAgentParserInterface::class)
                ? app(UserAgentParserInterface::class)
                : new UaDetectorAdapter());
    }
    /**
     * Country code => [name, lat, lon] fallback centroids for map plotting.
     *
     * @var array<string, array{0: string, 1: float, 2: float}>
     */
    private const COUNTRY_CENTROIDS = [
        'IN' => ['India', 20.5937, 78.9629],
        'US' => ['United States', 37.0902, -95.7129],
        'GB' => ['United Kingdom', 55.3781, -3.4360],
        'AE' => ['United Arab Emirates', 23.4241, 53.8478],
        'SG' => ['Singapore', 1.3521, 103.8198],
        'DE' => ['Germany', 51.1657, 10.4515],
        'FR' => ['France', 46.2276, 2.2137],
        'CA' => ['Canada', 56.1304, -106.3468],
        'AU' => ['Australia', -25.2744, 133.7751],
        'JP' => ['Japan', 36.2048, 138.2529],
        'BR' => ['Brazil', -14.2350, -51.9253],
        'NL' => ['Netherlands', 52.1326, 5.2913],
        'LO' => ['Local Network', 28.6139, 77.2090],
    ];

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function recordFromRequest(
        ?Request $request,
        ?User $user,
        string $eventType = 'login',
        string $status = 'success',
        string $authMethod = 'web_session',
        array $overrides = [],
    ): ?UserAccessLog {
        if (! Schema::hasTable('user_access_logs')) {
            return null;
        }

        $ip = $this->resolveClientIp($request, $overrides);
        $userAgent = $overrides['user_agent'] ?? $request?->userAgent();
        $uaString = is_string($userAgent) ? Str::limit($userAgent, 500, '') : null;

        [$deviceType, $os, $browser] = $this->parseUserAgent($uaString ?? '');
        $location = $this->resolveLocation($request, is_string($ip) ? $ip : null, $overrides);

        $orgId = $overrides['organization_id'] ?? null;
        if ($orgId === null && $request !== null && $request->hasSession()) {
            $sessionOrg = $request->session()->get('active_organization_id');
            if (is_numeric($sessionOrg)) {
                $orgId = (int) $sessionOrg;
            }
        }
        if ($orgId === null && $user !== null) {
            $orgId = $user->organizations()
                ->where('organizations.status', 'active')
                ->orderBy('organizations.id')
                ->value('organizations.id');
        }

        $userRole = $overrides['user_role'] ?? null;
        if ($userRole === null && $user !== null) {
            $userRole = $user->isSuperadmin()
                ? 'superadmin'
                : ($orgId !== null ? $user->roleIn((int) $orgId) : null);
        }

        $sessionId = $overrides['session_id'] ?? null;
        if ($sessionId === null && $request !== null && $request->hasSession()) {
            $rawSid = $request->session()->getId();
            $sessionId = $rawSid !== '' ? substr($rawSid, 0, 16) . '...' : null;
        }

        $acceptLang = $request?->header('Accept-Language') ?? '';
        $fingerprint = $overrides['device_fingerprint']
            ?? substr(hash('sha256', ($uaString ?? '') . '|' . $acceptLang . '|' . ($ip ?? '')), 0, 24);

        $ipHash = is_string($ip) && $ip !== ''
            ? substr(hash_hmac('sha256', $ip, (string) config('app.key')), 0, 32)
            : null;

        $email = $overrides['user_email'] ?? $user?->email;
        $identifierType = $overrides['identifier_type'] ?? ($email ? 'email' : ($sessionId ? 'session_id' : 'ip_hash'));
        $identifierValue = $overrides['identifier_value'] ?? ($email ?: ($sessionId ?: $ipHash));

        return UserAccessLog::query()->create([
            'user_id' => $user?->id,
            'organization_id' => $orgId !== null ? (int) $orgId : null,
            'user_name' => $overrides['user_name'] ?? $user?->name,
            'user_email' => $email,
            'user_role' => $userRole,
            'event_type' => $eventType,
            'auth_method' => $authMethod,
            'status' => $status,
            'request_path' => $overrides['request_path'] ?? ($request ? '/' . ltrim($request->path(), '/') : null),
            'ip_address' => is_string($ip) ? Str::limit($ip, 45, '') : null,
            'country' => $location['country'],
            'country_code' => $location['country_code'],
            'region' => $location['region'],
            'city' => $location['city'],
            'latitude' => $location['latitude'],
            'longitude' => $location['longitude'],
            'timezone' => $location['timezone'],
            'device_type' => $overrides['device_type'] ?? $deviceType,
            'os' => $overrides['os'] ?? $os,
            'browser' => $overrides['browser'] ?? $browser,
            'user_agent' => $uaString,
            'identifier_type' => $identifierType,
            'identifier_value' => is_string($identifierValue) ? Str::limit($identifierValue, 191, '') : null,
            'session_id' => $sessionId,
            'device_fingerprint' => $fingerprint,
            'ip_hash' => $ipHash,
            'metadata' => $overrides['metadata'] ?? null,
            'accessed_at' => $overrides['accessed_at'] ?? now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function applyFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['organization_id']) && ctype_digit((string) $filters['organization_id'])) {
            $query->where('organization_id', (int) $filters['organization_id']);
        }

        if (! empty($filters['user_id']) && ctype_digit((string) $filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        $eventType = $filters['event_type'] ?? null;
        if (is_string($eventType) && in_array($eventType, UserAccessLog::EVENT_TYPES, true)) {
            $query->where('event_type', $eventType);
        }

        $status = $filters['status'] ?? null;
        if (is_string($status) && in_array($status, UserAccessLog::STATUSES, true)) {
            $query->where('status', $status);
        }

        $country = trim((string) ($filters['country'] ?? ''));
        if ($country !== '') {
            $query->where(function (Builder $q) use ($country): void {
                $q->where('country_code', strtoupper($country))
                    ->orWhere('country', $country);
            });
        }

        $city = trim((string) ($filters['city'] ?? ''));
        if ($city !== '') {
            SqlSearchHelper::applyCaseInsensitiveLike($query, ['city', 'region'], $city);
        }

        $deviceType = $filters['device_type'] ?? null;
        if (is_string($deviceType) && in_array($deviceType, UserAccessLog::DEVICE_TYPES, true)) {
            $query->where('device_type', $deviceType);
        }

        $os = trim((string) ($filters['os'] ?? ''));
        if ($os !== '') {
            $query->where('os', $os);
        }

        $browser = trim((string) ($filters['browser'] ?? ''));
        if ($browser !== '') {
            $query->where('browser', $browser);
        }

        $identifierType = $filters['identifier_type'] ?? null;
        if (is_string($identifierType) && in_array($identifierType, UserAccessLog::IDENTIFIER_TYPES, true)) {
            $query->where('identifier_type', $identifierType);
        }

        $identifierSearch = trim((string) ($filters['identifier'] ?? $filters['search'] ?? ''));
        if ($identifierSearch !== '') {
            SqlSearchHelper::applyCaseInsensitiveLike($query, [
                'identifier_value',
                'user_email',
                'user_name',
                'device_fingerprint',
                'session_id',
                'ip_address',
                'city',
                'country',
            ], $identifierSearch);
        }

        $dateFrom = $filters['date_from'] ?? null;
        if (is_string($dateFrom) && trim($dateFrom) !== '') {
            try {
                $query->where('accessed_at', '>=', Carbon::parse($dateFrom)->startOfDay());
            } catch (\Throwable) {
                // Ignore invalid date filter
            }
        }

        $dateTo = $filters['date_to'] ?? null;
        if (is_string($dateTo) && trim($dateTo) !== '') {
            try {
                $query->where('accessed_at', '<=', Carbon::parse($dateTo)->endOfDay());
            } catch (\Throwable) {
                // Ignore invalid date filter
            }
        }

        return $query;
    }

    /**
     * Build synchronized heatmap aggregations + filtered listing.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildHeatmapPayload(array $filters, int $perPage = 50, int $page = 1): array
    {
        $baseQuery = $this->applyFilters(UserAccessLog::query(), $filters);

        $totalAccesses = (clone $baseQuery)->count();
        $uniqueUsers = (clone $baseQuery)->whereNotNull('user_id')->distinct('user_id')->count('user_id');
        $uniqueLocations = (clone $baseQuery)->whereNotNull('city')->distinct('city')->count('city');
        $uniqueDevices = (clone $baseQuery)->whereNotNull('device_fingerprint')->distinct('device_fingerprint')->count('device_fingerprint');
        $uniqueIdentifiers = (clone $baseQuery)->whereNotNull('identifier_value')->distinct('identifier_value')->count('identifier_value');
        $failedCount = (clone $baseQuery)->whereIn('status', ['failed', 'blocked'])->count();

        // Geographic hotspots for SVG World Map
        $geoHotspots = (clone $baseQuery)
            ->select([
                'country_code',
                'country',
                'city',
                DB::raw('AVG(latitude) as latitude'),
                DB::raw('AVG(longitude) as longitude'),
                DB::raw('COUNT(*) as access_count'),
                DB::raw('COUNT(DISTINCT user_id) as unique_users'),
                DB::raw("SUM(CASE WHEN status IN ('failed', 'blocked') THEN 1 ELSE 0 END) as failed_count"),
            ])
            ->groupBy('country_code', 'country', 'city')
            ->orderByDesc('access_count')
            ->limit(40)
            ->get()
            ->map(function ($row): array {
                $code = strtoupper((string) ($row->country_code ?? 'XX'));
                $lat = $row->latitude !== null ? (float) $row->latitude : (self::COUNTRY_CENTROIDS[$code][1] ?? 20.0);
                $lon = $row->longitude !== null ? (float) $row->longitude : (self::COUNTRY_CENTROIDS[$code][2] ?? 0.0);

                return [
                    'country_code' => $code,
                    'country' => $row->country ?? (self::COUNTRY_CENTROIDS[$code][0] ?? 'Unknown'),
                    'city' => $row->city ?? 'Unknown',
                    'latitude' => round($lat, 4),
                    'longitude' => round($lon, 4),
                    'access_count' => (int) $row->access_count,
                    'unique_users' => (int) $row->unique_users,
                    'failed_count' => (int) $row->failed_count,
                ];
            })
            ->values()
            ->all();

        // Location x Device Type Matrix
        $topCountries = (clone $baseQuery)
            ->select(['country', 'country_code', DB::raw('COUNT(*) as total')])
            ->groupBy('country', 'country_code')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $deviceCols = UserAccessLog::DEVICE_TYPES;
        $rawMatrix = (clone $baseQuery)
            ->select(['country', 'device_type', DB::raw('COUNT(*) as total')])
            ->groupBy('country', 'device_type')
            ->get();

        $matrixLookup = [];
        $matrixMax = 1;
        foreach ($rawMatrix as $item) {
            $c = (string) ($item->country ?? 'Unknown');
            $d = (string) ($item->device_type ?? 'Desktop');
            $cnt = (int) $item->total;
            $matrixLookup[$c][$d] = $cnt;
            if ($cnt > $matrixMax) {
                $matrixMax = $cnt;
            }
        }

        $locationDeviceRows = [];
        foreach ($topCountries as $cRow) {
            $cName = (string) ($cRow->country ?? 'Unknown');
            $cells = [];
            foreach ($deviceCols as $dev) {
                $cells[$dev] = $matrixLookup[$cName][$dev] ?? 0;
            }
            $locationDeviceRows[] = [
                'country' => $cName,
                'country_code' => (string) ($cRow->country_code ?? 'XX'),
                'total' => (int) $cRow->total,
                'cells' => $cells,
            ];
        }

        // Time Heatmap: Day of Week (Mon=0..Sun=6) x Hour (0..23)
        $timeGrid = array_fill(0, 7, array_fill(0, 24, 0));
        $timeMax = 1;
        $timestamps = (clone $baseQuery)
            ->orderByDesc('accessed_at')
            ->limit(2000)
            ->pluck('accessed_at');

        foreach ($timestamps as $ts) {
            if (! $ts instanceof Carbon) {
                continue;
            }
            $dayIdx = ((int) $ts->dayOfWeekIso) - 1; // 0 = Mon .. 6 = Sun
            $hourIdx = (int) $ts->hour;
            $timeGrid[$dayIdx][$hourIdx]++;
            if ($timeGrid[$dayIdx][$hourIdx] > $timeMax) {
                $timeMax = $timeGrid[$dayIdx][$hourIdx];
            }
        }

        // Identifier Type x Status Matrix
        $identRaw = (clone $baseQuery)
            ->select(['identifier_type', 'status', DB::raw('COUNT(*) as total')])
            ->groupBy('identifier_type', 'status')
            ->get();

        $identMatrix = [];
        $identMax = 1;
        foreach (UserAccessLog::IDENTIFIER_TYPES as $iType) {
            $identMatrix[$iType] = ['success' => 0, 'failed' => 0, 'blocked' => 0, 'total' => 0];
        }
        foreach ($identRaw as $row) {
            $iType = (string) $row->identifier_type;
            $st = (string) $row->status;
            $cnt = (int) $row->total;
            if (! isset($identMatrix[$iType])) {
                $identMatrix[$iType] = ['success' => 0, 'failed' => 0, 'blocked' => 0, 'total' => 0];
            }
            $identMatrix[$iType][$st] = ($identMatrix[$iType][$st] ?? 0) + $cnt;
            $identMatrix[$iType]['total'] += $cnt;
            if ($cnt > $identMax) {
                $identMax = $cnt;
            }
        }

        // Breakdowns
        $byDevice = (clone $baseQuery)
            ->select(['device_type as label', DB::raw('COUNT(*) as total')])
            ->groupBy('device_type')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['label' => (string) $r->label, 'total' => (int) $r->total])
            ->all();

        $byOs = (clone $baseQuery)
            ->select(['os as label', DB::raw('COUNT(*) as total')])
            ->groupBy('os')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($r) => ['label' => (string) ($r->label ?: 'Unknown'), 'total' => (int) $r->total])
            ->all();

        $byBrowser = (clone $baseQuery)
            ->select(['browser as label', DB::raw('COUNT(*) as total')])
            ->groupBy('browser')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($r) => ['label' => (string) ($r->label ?: 'Unknown'), 'total' => (int) $r->total])
            ->all();

        $topIdentifiers = (clone $baseQuery)
            ->select([
                'identifier_type',
                'identifier_value',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status IN ('failed', 'blocked') THEN 1 ELSE 0 END) as failed_count"),
                DB::raw('MAX(accessed_at) as last_seen'),
            ])
            ->whereNotNull('identifier_value')
            ->groupBy('identifier_type', 'identifier_value')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($r) => [
                'identifier_type' => (string) $r->identifier_type,
                'identifier_value' => (string) $r->identifier_value,
                'total' => (int) $r->total,
                'failed_count' => (int) $r->failed_count,
                'last_seen' => $r->last_seen ? Carbon::parse($r->last_seen)->toIso8601String() : null,
            ])
            ->all();

        // Paginated Listing (using exact same filters)
        $perPage = min(max($perPage, 10), 200);
        $page = max($page, 1);
        $paginator = (clone $baseQuery)
            ->with(['organization:id,name,slug', 'user:id,name,email,is_superadmin'])
            ->orderByDesc('accessed_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);

        $listingRows = collect($paginator->items())->map(function (UserAccessLog $log): array {
            return [
                'id' => $log->id,
                'user_id' => $log->user_id,
                'user_name' => $log->user_name ?? $log->user?->name ?? 'Guest / Unknown',
                'user_email' => $log->user_email ?? $log->user?->email ?? '—',
                'user_role' => $log->user_role ?? ($log->user?->isSuperadmin() ? 'superadmin' : '—'),
                'organization_id' => $log->organization_id,
                'organization_name' => $log->organization?->name ?? 'Platform / Global',
                'event_type' => $log->event_type,
                'auth_method' => $log->auth_method,
                'status' => $log->status,
                'request_path' => $log->request_path,
                'ip_address' => $log->ip_address,
                'country' => $log->country,
                'country_code' => $log->country_code,
                'region' => $log->region,
                'city' => $log->city,
                'latitude' => $log->latitude,
                'longitude' => $log->longitude,
                'timezone' => $log->timezone,
                'device_type' => $log->device_type,
                'os' => $log->os,
                'browser' => $log->browser,
                'user_agent' => $log->user_agent,
                'identifier_type' => $log->identifier_type,
                'identifier_value' => $log->identifier_value,
                'session_id' => $log->session_id,
                'device_fingerprint' => $log->device_fingerprint,
                'ip_hash' => $log->ip_hash,
                'accessed_at' => $log->accessed_at?->toIso8601String(),
                'accessed_at_human' => $log->accessed_at?->format('Y-m-d H:i:s'),
            ];
        })->all();

        return [
            'kpis' => [
                'total_accesses' => $totalAccesses,
                'unique_users' => $uniqueUsers,
                'unique_locations' => $uniqueLocations,
                'unique_devices' => $uniqueDevices,
                'unique_identifiers' => $uniqueIdentifiers,
                'failed_count' => $failedCount,
            ],
            'heatmap' => [
                'geo_hotspots' => $geoHotspots,
                'location_device_matrix' => [
                    'columns' => $deviceCols,
                    'rows' => $locationDeviceRows,
                    'max' => $matrixMax,
                ],
                'time_matrix' => [
                    'days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    'grid' => $timeGrid,
                    'max' => $timeMax,
                ],
                'identifier_matrix' => [
                    'rows' => $identMatrix,
                    'max' => $identMax,
                ],
            ],
            'breakdowns' => [
                'by_device' => $byDevice,
                'by_os' => $byOs,
                'by_browser' => $byBrowser,
                'top_identifiers' => $topIdentifiers,
            ],
            'listing' => [
                'data' => $listingRows,
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function filterOptions(): array
    {
        if (! Schema::hasTable('user_access_logs')) {
            return [
                'countries' => [],
                'oses' => [],
                'browsers' => [],
            ];
        }

        return [
            'countries' => UserAccessLog::query()
                ->whereNotNull('country')
                ->distinct()
                ->orderBy('country')
                ->pluck('country')
                ->all(),
            'oses' => UserAccessLog::query()
                ->whereNotNull('os')
                ->distinct()
                ->orderBy('os')
                ->pluck('os')
                ->all(),
            'browsers' => UserAccessLog::query()
                ->whereNotNull('browser')
                ->distinct()
                ->orderBy('browser')
                ->pluck('browser')
                ->all(),
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    public function parseUserAgent(string $ua): array
    {
        return $this->userAgentParser->parse($ua);
    }

    /**
     * Resolve the client's IP address, preferring proxy/CDN public IP headers when available.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function resolveClientIp(?Request $request, array $overrides = []): ?string
    {
        if (! empty($overrides['ip_address']) && is_string($overrides['ip_address'])) {
            return trim($overrides['ip_address']);
        }

        if ($request === null) {
            return null;
        }

        $candidates = [
            $request->header('CF-Connecting-IP'),
            $request->header('True-Client-IP'),
            $request->header('X-Real-IP'),
        ];

        $forwardedFor = $request->header('X-Forwarded-For');
        if (is_string($forwardedFor) && $forwardedFor !== '') {
            foreach (explode(',', $forwardedFor) as $part) {
                $candidates[] = trim($part);
            }
        }

        $candidates[] = $request->ip();

        $firstValid = null;
        foreach ($candidates as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }
            $ip = trim($candidate);
            if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
                continue;
            }
            if ($firstValid === null) {
                $firstValid = $ip;
            }
            if (! $this->isPrivateIp($ip)) {
                return $ip;
            }
        }

        return $firstValid;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{country: string, country_code: string, region: ?string, city: string, latitude: float, longitude: float, timezone: ?string}
     */
    public function resolveLocation(?Request $request, ?string $ip, array $overrides = []): array
    {
        $countryCode = strtoupper((string) ($overrides['country_code']
            ?? $this->firstHeader($request, ['CF-IPCountry', 'X-Vercel-IP-Country', 'CloudFront-Viewer-Country', 'X-Country-Code', 'X-Geo-Country-Code'])
            ?? ''));

        if ($countryCode === 'XX' || $countryCode === 'T1') {
            $countryCode = '';
        }

        $country = $overrides['country']
            ?? $this->firstHeader($request, ['X-Country-Name', 'X-Geo-Country']);

        $region = $overrides['region']
            ?? $this->firstHeader($request, ['CF-Region', 'X-Vercel-IP-Country-Region', 'CloudFront-Viewer-Country-Region-Name', 'X-Region-Name', 'X-Geo-Region']);

        $city = $overrides['city']
            ?? $this->firstHeader($request, ['CF-IPCity', 'X-Vercel-IP-City', 'CloudFront-Viewer-City', 'X-City', 'X-Geo-City']);

        if (is_string($city) && str_contains($city, '%')) {
            $city = rawurldecode($city);
        }
        if (is_string($region) && str_contains($region, '%')) {
            $region = rawurldecode($region);
        }

        $lat = $overrides['latitude']
            ?? $this->firstHeader($request, ['CF-IPLatitude', 'X-Vercel-IP-Latitude', 'CloudFront-Viewer-Latitude', 'X-Geo-Latitude']);
        $lon = $overrides['longitude']
            ?? $this->firstHeader($request, ['CF-IPLongitude', 'X-Vercel-IP-Longitude', 'CloudFront-Viewer-Longitude', 'X-Geo-Longitude']);
        $timezone = $overrides['timezone']
            ?? $this->firstHeader($request, ['CF-Timezone', 'X-Vercel-IP-Timezone', 'CloudFront-Viewer-Time-Zone', 'X-Timezone'])
            ?? config('app.timezone');

        if ($countryCode === '' && $ip !== null && $this->isPrivateIp($ip)) {
            $countryCode = 'LO';
            $country = $country ?? 'Local Network';
            $region = $region ?? 'Internal';
            $city = $city ?? 'Localhost';
        } elseif ($ip !== null && ! $this->isPrivateIp($ip) && ($countryCode === '' || $city === null || trim((string) $city) === '' || ! is_numeric($lat) || ! is_numeric($lon))) {
            $geo = $this->lookupIpLocation($ip);
            if ($geo !== null) {
                if ($countryCode === '' && ! empty($geo['country_code'])) {
                    $countryCode = $geo['country_code'];
                }
                if ($country === null && ! empty($geo['country'])) {
                    $country = $geo['country'];
                }
                if ($region === null && ! empty($geo['region'])) {
                    $region = $geo['region'];
                }
                if (($city === null || trim((string) $city) === '') && ! empty($geo['city'])) {
                    $city = $geo['city'];
                }
                if (! is_numeric($lat) && is_numeric($geo['latitude'] ?? null)) {
                    $lat = $geo['latitude'];
                }
                if (! is_numeric($lon) && is_numeric($geo['longitude'] ?? null)) {
                    $lon = $geo['longitude'];
                }
                if (! empty($geo['timezone']) && empty($overrides['timezone'])) {
                    $timezone = $geo['timezone'];
                }
            }
        }

        if ($countryCode === '' || $countryCode === 'XX') {
            $countryCode = 'XX';
        }

        if ($country === null) {
            $country = self::COUNTRY_CENTROIDS[$countryCode][0] ?? 'Unknown';
        }

        if ($city === null || trim((string) $city) === '') {
            $city = $countryCode === 'LO' ? 'Localhost' : 'Unknown';
        }

        $resolvedLat = is_numeric($lat)
            ? (float) $lat
            : (self::COUNTRY_CENTROIDS[$countryCode][1] ?? 20.5937);
        $resolvedLon = is_numeric($lon)
            ? (float) $lon
            : (self::COUNTRY_CENTROIDS[$countryCode][2] ?? 78.9629);

        return [
            'country' => (string) $country,
            'country_code' => $countryCode,
            'region' => $region !== null ? (string) $region : null,
            'city' => (string) $city,
            'latitude' => $resolvedLat,
            'longitude' => $resolvedLon,
            'timezone' => is_string($timezone) ? $timezone : null,
        ];
    }

    /**
     * @param  list<string>  $names
     */
    private function firstHeader(?Request $request, array $names): ?string
    {
        if ($request === null) {
            return null;
        }

        foreach ($names as $name) {
            $val = $request->header($name);
            if (is_string($val) && trim($val) !== '') {
                return trim($val);
            }
        }

        return null;
    }

    /**
     * Lookup public IP geolocation via the upgrade-resilient GeoIpResolverInterface adapter.
     *
     * @return ?array{country_code: string, country: ?string, region: ?string, city: ?string, latitude: ?float, longitude: ?float, timezone: ?string}
     */
    public function lookupIpLocation(string $ip): ?array
    {
        return $this->geoIpResolver->resolve($ip);
    }

    private function isPrivateIp(string $ip): bool
    {
        if (in_array($ip, ['127.0.0.1', '::1', 'localhost'], true)) {
            return true;
        }

        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }
}
