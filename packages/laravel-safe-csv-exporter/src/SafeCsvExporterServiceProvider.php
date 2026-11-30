<?php

namespace DevlupSoft\SafeCsvExporter;

use DevlupSoft\SafeCsvExporter\Adapters\CsvExporterAdapter;
use DevlupSoft\SafeCsvExporter\Contracts\CsvSanitizerInterface;
use DevlupSoft\SafeCsvExporter\Contracts\TabularExporterInterface;
use DevlupSoft\SafeCsvExporter\Security\FormulaSafeCsvSanitizer;
use Illuminate\Support\ServiceProvider;

class SafeCsvExporterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CsvSanitizerInterface::class, FormulaSafeCsvSanitizer::class);
        $this->app->singleton(TabularExporterInterface::class, CsvExporterAdapter::class);
    }
}
