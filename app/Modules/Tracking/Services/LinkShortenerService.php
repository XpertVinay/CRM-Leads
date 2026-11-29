<?php

namespace App\Modules\Tracking\Services;

use App\Models\Organization;
use App\Modules\CustomFields\Models\CustomFieldDefinition;
use App\Modules\Leads\Services\LeadAssignmentService;
use App\Modules\Subscriptions\Services\PlanQuotaService;
use App\Modules\Tenancy\Models\OrganizationSetting;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Events\LinkClickedEvent;
use App\Modules\Tracking\Events\TouchpointCreatedEvent;
use App\Modules\Tracking\Models\LinkClick;
use App\Modules\Tracking\Models\Touchpoint;
use App\Modules\Tracking\Models\TrackingLink;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class LinkShortenerService
{
    public const CLICK_TOKEN_COOKIE = 'click_token';

    public const CLICK_SESSION_COOKIE = 'click_session';

    private const SESSION_CLICKS_KEY = 'tracking_link_clicks';

    private const SESSION_ID_KEY = '_sid';

    private const MAX_SESSION_COOKIE_LINKS = 20;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(Organization|int $organization, array $attributes): TrackingLink
    {
        $organizationId = $organization instanceof Organization ? (int) $organization->id : $organization;

        $rawCode = isset($attributes['code']) ? trim((string) $attributes['code']) : '';
        $code = $rawCode !== '' ? Str::slug($rawCode) : null;

        if ($rawCode !== '' && $code === '') {
            throw ValidationException::withMessages([
                'code' => ['Tracking link code must contain alphanumeric characters.'],
            ]);
        }

        $rawSlug = isset($attributes['slug']) ? trim((string) $attributes['slug']) : '';
        $slug = $rawSlug !== '' ? Str::limit(Str::slug($rawSlug), 100, '') : null;

        $assignedUserId = isset($attributes['assigned_user_id']) && $attributes['assigned_user_id'] !== ''
            ? (int) $attributes['assigned_user_id']
            : null;
        if ($assignedUserId !== null) {
            app(LeadAssignmentService::class)->assertOrganizationMember($organizationId, $assignedUserId);
        }

        $campaignId = isset($attributes['campaign_id']) && $attributes['campaign_id'] !== ''
            ? (int) $attributes['campaign_id']
            : null;
        if ($campaignId !== null) {
            $campaignExists = \App\Modules\Campaigns\Models\Campaign::withoutGlobalScope(OrganizationScope::class)
                ->where('organization_id', $organizationId)
                ->where('id', $campaignId)
                ->exists();
            if (!$campaignExists) {
                throw ValidationException::withMessages([
                    'campaign_id' => ['The selected campaign does not belong to this organization.'],
                ]);
            }
        }

        $captureFieldIds = $this->sanitizeCaptureCustomFieldIds(
            $organizationId,
            $attributes['capture_custom_field_ids'] ?? null,
        );

        return DB::transaction(function () use (
            $organizationId,
            $attributes,
            $code,
            $slug,
            $assignedUserId,
            $campaignId,
            $captureFieldIds,
        ): TrackingLink {
            DB::table('organizations')
                ->where('id', $organizationId)
                ->lockForUpdate()
                ->first();

            $quotaService = app(PlanQuotaService::class);
            if (! $quotaService->canCreateTrackingLink($organizationId)) {
                throw ValidationException::withMessages([
                    'tracking_link_limit' => [$quotaService->trackingLinkLimitMessage($organizationId)],
                ]);
            }

            $resolvedCode = $code ?? $this->generateUniqueCode();
            if (TrackingLink::withoutGlobalScope(OrganizationScope::class)->where('code', $resolvedCode)->exists()) {
                throw ValidationException::withMessages([
                    'code' => ['The tracking link code has already been taken.'],
                ]);
            }

            if ($slug !== null && $slug !== '' && TrackingLink::withoutGlobalScope(OrganizationScope::class)->where('slug', $slug)->exists()) {
                throw ValidationException::withMessages([
                    'slug' => ['The tracking link slug has already been taken.'],
                ]);
            }

            $destinationUrl = trim((string) ($attributes['destination_url'] ?? ''));
            if ($destinationUrl === '') {
                $destinationUrl = url('/go/' . ($slug ?: $resolvedCode));
            }
            $scheme = strtolower((string) parse_url($destinationUrl, PHP_URL_SCHEME));
            if (!filter_var($destinationUrl, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
                throw ValidationException::withMessages([
                    'destination_url' => ['Destination URL must be a valid http or https URL.'],
                ]);
            }

            return TrackingLink::create([
                'organization_id' => $organizationId,
                'campaign_id' => $campaignId,
                'code' => Str::limit($resolvedCode, 32, ''),
                'slug' => $slug !== '' ? $slug : null,
                'name' => trim((string) $attributes['name']),
                'destination_url' => $destinationUrl,
                'channel' => (string) $attributes['channel'],
                'source' => $this->nullableTrim($attributes['source'] ?? null),
                'medium' => $this->nullableTrim($attributes['medium'] ?? null),
                'utm_source' => $this->nullableTrim($attributes['utm_source'] ?? null),
                'utm_medium' => $this->nullableTrim($attributes['utm_medium'] ?? null),
                'utm_campaign' => $this->nullableTrim($attributes['utm_campaign'] ?? null),
                'utm_term' => $this->nullableTrim($attributes['utm_term'] ?? null),
                'utm_content' => $this->nullableTrim($attributes['utm_content'] ?? null),
                'ad_spend' => $attributes['ad_spend'] ?? 0,
                'whatsapp_number' => $this->nullableTrim($attributes['whatsapp_number'] ?? null),
                'whatsapp_message' => $this->nullableTrim($attributes['whatsapp_message'] ?? null),
                'capture_custom_field_ids' => $captureFieldIds,
                'assigned_user_id' => $assignedUserId,
                'auto_assign_round_robin' => (bool) ($attributes['auto_assign_round_robin'] ?? false),
                'is_active' => array_key_exists('is_active', $attributes) ? (bool) $attributes['is_active'] : true,
                'expires_at' => $attributes['expires_at'] ?? null,
            ]);
        });
    }

    /**
     * @return array<int, int>|null
     */
    public function sanitizeCaptureCustomFieldIds(int $organizationId, mixed $rawIds): ?array
    {
        if (!is_array($rawIds) || $rawIds === []) {
            return null;
        }

        $candidateIds = array_values(array_unique(array_filter(
            array_map('intval', $rawIds),
            static fn(int $id): bool => $id > 0,
        )));

        if ($candidateIds === []) {
            return null;
        }

        $validIds = CustomFieldDefinition::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organizationId)
            ->where('entity_type', 'lead')
            ->whereIn('id', $candidateIds)
            ->orderBy('order_index')
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn($id): int => (int) $id)
            ->values()
            ->all();

        return $validIds !== [] ? $validIds : null;
    }

    public function generateUniqueCode(int $length = 8): string
    {
        do {
            $candidate = Str::lower(Str::random($length));
        } while (TrackingLink::withoutGlobalScope(OrganizationScope::class)->where('code', $candidate)->exists());

        return $candidate;
    }

    public function hashIp(string $ip, ?CarbonInterface $date = null): string
    {
        $day = ($date ?? now('UTC'))->toDateString();
        $secret = (string) config('app.key') . '|' . $day;

        return hash_hmac('sha256', $ip, $secret);
    }

    public function shouldSkipClickRecording(Request $request): bool
    {
        if ($request->isMethod('HEAD')) {
            return true;
        }

        $prefetchHeaders = [
            'Purpose' => 'prefetch',
            'Sec-Purpose' => 'prefetch',
            'X-Purpose' => 'preview',
            'X-Moz' => 'prefetch',
        ];

        foreach ($prefetchHeaders as $header => $expected) {
            $value = strtolower(trim((string) $request->headers->get($header, '')));
            if ($value === $expected) {
                return true;
            }
        }

        $ua = strtolower(trim((string) ($request->userAgent() ?? '')));
        if ($ua === '') {
            return false;
        }

        $previewBots = [
            'facebookexternalhit',
            'facebot',
            'twitterbot',
            'linkedinbot',
            'slackbot',
            'telegrambot',
            'discordbot',
            'applebot',
        ];

        foreach ($previewBots as $bot) {
            if (str_contains($ua, $bot)) {
                return true;
            }
        }

        return ! str_contains($ua, 'mozilla/') && str_starts_with($ua, 'whatsapp/');
    }

    public function resolveSessionClick(TrackingLink $link, Request $request): ?LinkClick
    {
        $linkKey = (string) $link->id;

        if ($request->hasSession()) {
            $session = $request->session();
            $sessionId = $session->getId();
            $sessionClicks = $session->get(self::SESSION_CLICKS_KEY);

            if (is_array($sessionClicks) && ($sessionClicks[self::SESSION_ID_KEY] ?? null) === $sessionId) {
                $token = $sessionClicks[$linkKey] ?? $sessionClicks[(int) $link->id] ?? null;
                $existing = $this->findExistingClick($link, is_string($token) ? $token : null);
                if ($existing !== null) {
                    return $existing;
                }
            }
        }

        $cookieMap = $this->readSessionCookieMap($request);
        $cookieToken = $cookieMap[$linkKey] ?? null;
        if (is_string($cookieToken) && $cookieToken !== '') {
            $existing = $this->findExistingClick($link, $cookieToken);
            if ($existing !== null) {
                $this->storeSessionClick($link, $existing, $request);

                return $existing;
            }
        }

        if ($this->hasActiveSessionCookie($request)) {
            $sessionId = $request->session()->getId();
            $cachedToken = Cache::get($this->sessionClickCacheKey($sessionId, (int) $link->id));
            if (is_string($cachedToken) && $cachedToken !== '') {
                $existing = $this->findExistingClick($link, $cachedToken);
                if ($existing !== null) {
                    $this->storeSessionClick($link, $existing, $request);

                    return $existing;
                }
            }
        }

        return null;
    }

    /**
     * @template TResponse of SymfonyResponse
     *
     * @param  TResponse  $response
     * @return TResponse
     */
    public function attachClickCookies(
        SymfonyResponse $response,
        TrackingLink $link,
        LinkClick $click,
        Request $request,
    ): SymfonyResponse {
        $secure = $request->isSecure();

        $response->headers->setCookie(cookie(
            name: self::CLICK_TOKEN_COOKIE,
            value: $click->click_token,
            minutes: 60 * 24 * 30,
            path: '/',
            domain: null,
            secure: $secure,
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        ));

        $sessionMap = $this->readSessionCookieMap($request);
        $sessionMap[(string) $link->id] = $click->click_token;
        if (count($sessionMap) > self::MAX_SESSION_COOKIE_LINKS) {
            $sessionMap = array_slice($sessionMap, -self::MAX_SESSION_COOKIE_LINKS, self::MAX_SESSION_COOKIE_LINKS, true);
        }

        $response->headers->setCookie(cookie(
            name: self::CLICK_SESSION_COOKIE,
            value: (string) json_encode($sessionMap),
            minutes: 0,
            path: '/',
            domain: null,
            secure: $secure,
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        ));

        return $response;
    }

    public function recordClick(TrackingLink $link, Request $request): LinkClick
    {
        $existingClick = $this->resolveSessionClick($link, $request);
        if ($existingClick !== null) {
            return $existingClick;
        }

        if ($this->hasActiveSessionCookie($request)) {
            $lockKey = 'click_session_lock:'.sha1($request->session()->getId()).':'.$link->id;

            return Cache::lock($lockKey, 5)->block(2, function () use ($link, $request): LinkClick {
                $lockedExisting = $this->resolveSessionClick($link, $request);
                if ($lockedExisting !== null) {
                    return $lockedExisting;
                }

                return $this->createClickRecord($link, $request);
            });
        }

        return $this->createClickRecord($link, $request);
    }

    private function createClickRecord(TrackingLink $link, Request $request): LinkClick
    {
        $clickedAt = now();
        $clickToken = (string) Str::uuid();
        $rawIp = (string) ($request->ip() ?? '0.0.0.0');
        $ipHash = $this->hashIp($rawIp, $clickedAt->copy()->utc());
        $userAgent = $request->userAgent();
        $visitorHash = hash_hmac('sha256', $rawIp . '|' . (string) $userAgent, (string) config('app.key'));
        $referer = $request->headers->get('referer');
        $captureIp = OrganizationSetting::forOrganization((int) $link->organization_id)->capture_ip_address;
        [$device, $browser] = $this->parseUserAgent(is_string($userAgent) ? $userAgent : '');

        /** @var array{click: LinkClick, touchpoint: Touchpoint} $result */
        $result = DB::transaction(function () use ($link, $clickToken, $ipHash, $rawIp, $captureIp, $visitorHash, $userAgent, $device, $browser, $referer, $request, $clickedAt): array {
            $click = LinkClick::create([
                'organization_id' => (int) $link->organization_id,
                'tracking_link_id' => (int) $link->id,
                'click_token' => $clickToken,
                'ip_hash' => $ipHash,
                'ip_address' => $captureIp ? Str::limit($rawIp, 45, '') : null,
                'visitor_hash' => $visitorHash,
                'user_agent' => is_string($userAgent) && $userAgent !== '' ? Str::limit($userAgent, 255, '') : null,
                'device' => $device,
                'browser' => $browser,
                'referer' => is_string($referer) && $referer !== '' ? Str::limit($referer, 255, '') : null,
                'landing_page' => Str::limit($request->fullUrl(), 255, ''),
                'clicked_at' => $clickedAt,
            ]);

            $touchpoint = Touchpoint::create([
                'organization_id' => (int) $link->organization_id,
                'tracking_link_id' => (int) $link->id,
                'link_click_id' => (int) $click->id,
                'event_milestone' => 'click',
                'occurred_at' => $clickedAt,
                'metadata' => [
                    'channel' => $link->channel,
                    'utm_source' => $link->utm_source,
                    'utm_medium' => $link->utm_medium,
                    'utm_campaign' => $link->utm_campaign,
                ],
                'created_at' => $clickedAt,
            ]);

            return [
                'click' => $click,
                'touchpoint' => $touchpoint,
            ];
        });

        $this->storeSessionClick($link, $result['click'], $request);

        LinkClickedEvent::dispatch(
            (int) $link->organization_id,
            (int) $link->id,
            (int) $result['click']->id,
            $clickToken,
        );

        TouchpointCreatedEvent::dispatch(
            (int) $link->organization_id,
            (int) $result['touchpoint']->id,
            'click',
        );

        return $result['click'];
    }

    private function findExistingClick(TrackingLink $link, ?string $clickToken): ?LinkClick
    {
        if (! is_string($clickToken) || $clickToken === '') {
            return null;
        }

        return LinkClick::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', (int) $link->organization_id)
            ->where('tracking_link_id', (int) $link->id)
            ->where('click_token', $clickToken)
            ->first();
    }

    private function storeSessionClick(TrackingLink $link, LinkClick $click, Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $session = $request->session();
        $sessionId = $session->getId();
        $sessionClicks = $session->get(self::SESSION_CLICKS_KEY);

        if (! is_array($sessionClicks) || ($sessionClicks[self::SESSION_ID_KEY] ?? null) !== $sessionId) {
            $sessionClicks = [self::SESSION_ID_KEY => $sessionId];
        }

        $sessionClicks[(string) $link->id] = $click->click_token;
        $session->put(self::SESSION_CLICKS_KEY, $sessionClicks);

        $ttlMinutes = max(1, (int) config('session.lifetime', 120));
        Cache::put(
            $this->sessionClickCacheKey($sessionId, (int) $link->id),
            $click->click_token,
            now()->addMinutes($ttlMinutes),
        );
    }

    private function hasActiveSessionCookie(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        $cookieName = (string) config('session.cookie');

        return $cookieName !== '' && $request->cookies->has($cookieName);
    }

    private function sessionClickCacheKey(string $sessionId, int $linkId): string
    {
        return 'tracking_click_session:'.sha1($sessionId).':'.$linkId;
    }

    /**
     * @return array<string, string>
     */
    private function readSessionCookieMap(Request $request): array
    {
        $raw = $request->cookie(self::CLICK_SESSION_COOKIE);
        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        $map = [];
        foreach ($decoded as $key => $value) {
            if (is_scalar($key) && is_string($value) && $value !== '') {
                $map[(string) $key] = $value;
            }
        }

        return $map;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parseUserAgent(string $ua): array
    {
        $lower = strtolower($ua);
        $device = match (true) {
            str_contains($lower, 'ipad') || str_contains($lower, 'tablet') => 'Tablet',
            str_contains($lower, 'mobile') || str_contains($lower, 'android') || str_contains($lower, 'iphone') => 'Mobile',
            str_contains($lower, 'bot') || str_contains($lower, 'crawl') || str_contains($lower, 'spider') => 'Bot',
            default => 'Desktop',
        };

        $browser = match (true) {
            str_contains($lower, 'whatsapp') => 'WhatsApp',
            str_contains($lower, 'edg') => 'Edge',
            str_contains($lower, 'chrome') && !str_contains($lower, 'edg') => 'Chrome',
            str_contains($lower, 'safari') && !str_contains($lower, 'chrome') => 'Safari',
            str_contains($lower, 'firefox') => 'Firefox',
            default => 'Other',
        };

        return [$device, $browser];
    }
}
