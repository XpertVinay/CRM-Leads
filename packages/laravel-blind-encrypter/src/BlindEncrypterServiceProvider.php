<?php

namespace DevlupSoft\BlindEncrypter;

use DevlupSoft\BlindEncrypter\Adapters\IlluminateEncrypterAdapter;
use DevlupSoft\BlindEncrypter\Contracts\DataEncrypterInterface;
use Illuminate\Support\ServiceProvider;

class BlindEncrypterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(IlluminateEncrypterAdapter::class);
        $this->app->alias(IlluminateEncrypterAdapter::class, DataEncrypterInterface::class);
    }
}
