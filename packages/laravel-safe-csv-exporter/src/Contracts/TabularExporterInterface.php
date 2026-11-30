<?php

namespace DevlupSoft\SafeCsvExporter\Contracts;

use Symfony\Component\HttpFoundation\StreamedResponse;

interface TabularExporterInterface
{
    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int|string, mixed>>  $rows
     */
    public function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse;
}
