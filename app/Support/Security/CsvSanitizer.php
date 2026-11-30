<?php

namespace App\Support\Security;

use DevlupSoft\SafeCsvExporter\Contracts\CsvSanitizerInterface;
use DevlupSoft\SafeCsvExporter\Security\FormulaSafeCsvSanitizer;

/**
 * Backward-compatible static wrapper delegating to devlupsoft/laravel-safe-csv-exporter.
 */
final class CsvSanitizer
{
    public static function sanitizeCell(mixed $value): string
    {
        return self::resolver()->sanitizeCell($value);
    }

    /**
     * Sanitize an entire CSV row before passing it to fputcsv().
     *
     * @param  array<int, mixed>  $row
     * @return array<int, string>
     */
    public static function sanitizeRow(array $row): array
    {
        return self::resolver()->sanitizeRow($row);
    }

    private static function resolver(): CsvSanitizerInterface
    {
        if (app()->bound(CsvSanitizerInterface::class)) {
            return app(CsvSanitizerInterface::class);
        }

        return new FormulaSafeCsvSanitizer();
    }
}
