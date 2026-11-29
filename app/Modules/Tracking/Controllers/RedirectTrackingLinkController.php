<?php

namespace App\Modules\Tracking\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Models\TrackingLink;
use App\Modules\Tracking\Services\LinkShortenerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RedirectTrackingLinkController extends Controller
{
    public function __invoke(
        Request $request,
        string $code,
        LinkShortenerService $shortener,
    ): RedirectResponse {
        $trackingLink = TrackingLink::withoutGlobalScope(OrganizationScope::class)
            ->where('code', $code)
            ->where('is_active', true)
            ->firstOrFail();

        if (! $trackingLink->isUsable()) {
            abort(410, 'This tracking link has expired or is inactive.');
        }

        $scheme = strtolower((string) parse_url((string) $trackingLink->destination_url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            abort(400, 'Invalid destination URL.');
        }

        $targetUrl = $this->resolveRedirectTarget((string) $trackingLink->destination_url, $request);
        $redirect = redirect()->away($targetUrl, 302);

        if ($shortener->shouldSkipClickRecording($request)) {
            return $redirect;
        }

        $click = $shortener->recordClick($trackingLink, $request);

        return $shortener->attachClickCookies($redirect, $trackingLink, $click, $request);
    }

    /**
     * Keep internal /go/{slug} capture redirects on the current scheme and host
     * so session and click cookies are never dropped across http/https or www hops.
     */
    private function resolveRedirectTarget(string $destinationUrl, Request $request): string
    {
        $parsed = parse_url($destinationUrl);
        if (! is_array($parsed)) {
            return $destinationUrl;
        }

        $path = (string) ($parsed['path'] ?? '');
        if (! str_starts_with($path, '/go/')) {
            return $destinationUrl;
        }

        $targetHost = strtolower((string) ($parsed['host'] ?? ''));
        $currentHost = strtolower($request->getHost());
        $normalizeHost = static fn (string $host): string => preg_replace('/^www\./', '', $host) ?? $host;

        if ($targetHost === '' || $normalizeHost($targetHost) !== $normalizeHost($currentHost)) {
            return $destinationUrl;
        }

        $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?'.$parsed['query'] : '';

        return $request->getSchemeAndHttpHost().$path.$query;
    }
}
