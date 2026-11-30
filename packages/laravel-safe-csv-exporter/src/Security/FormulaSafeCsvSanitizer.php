<?php

namespace DevlupSoft\SafeCsvExporter\Security;

use DevlupSoft\SafeCsvExporter\Contracts\CsvSanitizerInterface;

final class FormulaSafeCsvSanitizer implements CsvSanitizerInterface
{
    public function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $stringValue = (string) $value;
        if ($stringValue === '') {
            return '';
        }

        if (
            preg_match('/^[\t\r\n ]*[=+\-@]/', $stringValue) === 1
            || str_starts_with($stringValue, "\t")
            || str_starts_with($stringValue, "\r")
        ) {
            return "'" . $stringValue;
        }

        return $stringValue;
    }

    /**
     * @param  array<int|string, mixed>  $row
     * @return array<int|string, string>
     */
    public function sanitizeRow(array $row): array
    {
        return array_map([$this, 'sanitizeCell'], $row);
    }
}
