<?php

namespace DevlupSoft\GeoIpAdapter\Contracts;

interface GeoIpResolverInterface
{
    /**
     * @return ?array{
     *     country_code: string,
     *     country: ?string,
     *     region: ?string,
     *     city: ?string,
     *     latitude: ?float,
     *     longitude: ?float,
     *     timezone: ?string
     * }
     */
    public function resolve(string $ip): ?array;
}
