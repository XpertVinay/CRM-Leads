<?php

namespace DevlupSoft\UaAdapter;

use DevlupSoft\UaAdapter\Adapters\UaDetectorAdapter;
use DevlupSoft\UaAdapter\Contracts\UserAgentParserInterface;
use Illuminate\Support\ServiceProvider;

class UaAdapterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(UserAgentParserInterface::class, UaDetectorAdapter::class);
    }
}
