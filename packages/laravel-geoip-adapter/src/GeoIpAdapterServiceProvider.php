<?php

namespace DevlupSoft\GeoIpAdapter;

use DevlupSoft\GeoIpAdapter\Adapters\GeoIpResolverAdapter;
use DevlupSoft\GeoIpAdapter\Contracts\GeoIpResolverInterface;
use Illuminate\Support\ServiceProvider;

class GeoIpAdapterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(GeoIpResolverInterface::class, GeoIpResolverAdapter::class);
    }
}
