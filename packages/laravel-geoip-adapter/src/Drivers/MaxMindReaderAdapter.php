<?php

namespace DevlupSoft\GeoIpAdapter\Drivers;

use GeoIp2\Database\Reader;

class MaxMindReaderAdapter extends Reader
{
    /**
     * @return ?array{country_code: string, country: ?string, region: ?string, city: ?string, latitude: ?float, longitude: ?float, timezone: ?string}
     */
    public function resolveNormalized(string $ip): ?array
    {
        $record = $this->city($ip);
        $code = strtoupper((string) ($record->country->isoCode ?? ''));

        if ($code === '' || $code === 'XX') {
            return null;
        }

        return [
            'country_code' => $code,
            'country' => $record->country->name ?? null,
            'region' => $record->mostSpecificSubdivision->name ?? null,
            'city' => $record->city->name ?? null,
            'latitude' => $record->location->latitude ?? null,
            'longitude' => $record->location->longitude ?? null,
            'timezone' => $record->location->timeZone ?? null,
        ];
    }
}
