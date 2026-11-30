<?php

namespace DevlupSoft\SafeCsvExporter\Adapters;

use DevlupSoft\SafeCsvExporter\Contracts\CsvSanitizerInterface;
use DevlupSoft\SafeCsvExporter\Contracts\TabularExporterInterface;
use DevlupSoft\SafeCsvExporter\Drivers\SanitizedOpenSpoutWriter;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CsvExporterAdapter implements TabularExporterInterface
{
    public function __construct(
        private readonly CsvSanitizerInterface $sanitizer,
    ) {}

    public function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            if ($this->canUseOpenSpout()) {
                try {
                    $writer = new SanitizedOpenSpoutWriter($this->sanitizer);
                    $writer->openToFile('php://output');
                    $writer->writeSanitizedRow($headers);
                    foreach ($rows as $row) {
                        $writer->writeSanitizedRow($row);
                    }
                    $writer->close();

                    return;
                } catch (\Throwable $e) {
                    Log::warning('SanitizedOpenSpoutWriter failed; falling back to native fputcsv.', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, $this->sanitizer->sanitizeRow($headers));
            foreach ($rows as $row) {
                fputcsv($out, $this->sanitizer->sanitizeRow($row));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function canUseOpenSpout(): bool
    {
        return class_exists(\OpenSpout\Writer\CSV\Writer::class)
            && class_exists(\OpenSpout\Common\Entity\Row::class)
            && method_exists(\OpenSpout\Common\Entity\Row::class, 'fromValues');
    }
}
