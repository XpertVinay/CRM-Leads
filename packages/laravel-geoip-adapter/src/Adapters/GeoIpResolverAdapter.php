<?php

namespace DevlupSoft\GeoIpAdapter\Adapters;

use DevlupSoft\GeoIpAdapter\Contracts\GeoIpResolverInterface;
use DevlupSoft\GeoIpAdapter\Drivers\MaxMindReaderAdapter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class GeoIpResolverAdapter implements GeoIpResolverInterface
{
    public function __construct(
        private readonly ?string $databasePath = null,
    ) {}

    public function resolve(string $ip): ?array
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false || $this->isPrivateIp($ip)) {
            return null;
        }

        $dbPath = $this->databasePath ?: (string) config('security.geoip_database_path', '');
        if ($dbPath !== '' && is_file($dbPath) && class_exists(\GeoIp2\Database\Reader::class)) {
            try {
                $reader = new MaxMindReaderAdapter($dbPath);
                $local = $reader->resolveNormalized($ip);
                if ($local !== null) {
                    return $local;
                }
            } catch (\Throwable $e) {
                Log::warning('MaxMindReaderAdapter failed; falling back to HTTP GeoIP.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $cacheKey = 'geoip:ip:v1:' . md5($ip);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $resolved = $this->tryIpWhoIs($ip) ?? $this->tryIpApi($ip);

        if ($resolved !== null) {
            Cache::put($cacheKey, $resolved, now()->addHours(24));
        }

        return $resolved;
    }

    private function tryIpWhoIs(string $ip): ?array
    {
        try {
            $res = Http::connectTimeout(2)
                ->timeout(2)
                ->acceptJson()
                ->get("https://ipwho.is/{$ip}");

            if ($res->successful() && $res->json('success') === true) {
                $code = strtoupper((string) $res->json('country_code', ''));
                if ($code !== '' && $code !== 'XX') {
                    return [
                        'country_code' => $code,
                        'country' => $res->json('country') ?: null,
                        'region' => $res->json('region') ?: null,
                        'city' => $res->json('city') ?: null,
                        'latitude' => is_numeric($res->json('latitude')) ? (float) $res->json('latitude') : null,
                        'longitude' => is_numeric($res->json('longitude')) ? (float) $res->json('longitude') : null,
                        'timezone' => $res->json('timezone.id') ?: null,
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall through to secondary provider
        }

        return null;
    }

    private function tryIpApi(string $ip): ?array
    {
        try {
            $res = Http::connectTimeout(2)
                ->timeout(2)
                ->acceptJson()
                ->get("http://ip-api.com/json/{$ip}", [
                    'fields' => 'status,country,countryCode,regionName,city,lat,lon,timezone',
                ]);

            if ($res->successful() && $res->json('status') === 'success') {
                $code = strtoupper((string) $res->json('countryCode', ''));
                if ($code !== '' && $code !== 'XX') {
                    return [
                        'country_code' => $code,
                        'country' => $res->json('country') ?: null,
                        'region' => $res->json('regionName') ?: null,
                        'city' => $res->json('city') ?: null,
                        'latitude' => is_numeric($res->json('lat')) ? (float) $res->json('lat') : null,
                        'longitude' => is_numeric($res->json('lon')) ? (float) $res->json('lon') : null,
                        'timezone' => $res->json('timezone') ?: null,
                    ];
                }
            }
        } catch (\Throwable) {
            // Never block request handling on GeoIP failure
        }

        return null;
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
