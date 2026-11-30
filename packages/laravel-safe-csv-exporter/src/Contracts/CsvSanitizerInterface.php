<?php

namespace DevlupSoft\SafeCsvExporter\Contracts;

interface CsvSanitizerInterface
{
    public function sanitizeCell(mixed $value): string;

    /**
     * @param  array<int|string, mixed>  $row
     * @return array<int|string, string>
     */
    public function sanitizeRow(array $row): array;
}
