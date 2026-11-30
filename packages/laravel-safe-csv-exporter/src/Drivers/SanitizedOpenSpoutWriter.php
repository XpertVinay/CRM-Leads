<?php

namespace DevlupSoft\SafeCsvExporter\Drivers;

use DevlupSoft\SafeCsvExporter\Contracts\CsvSanitizerInterface;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Options;
use OpenSpout\Writer\CSV\Writer;
use OpenSpout\Writer\WriterInterface;

/**
 * Decorates OpenSpout's final CSV Writer (implementing WriterInterface) to
 * enforce formula-injection sanitization on every written row.
 */
class SanitizedOpenSpoutWriter implements WriterInterface
{
    private Writer $inner;

    public function __construct(
        private readonly CsvSanitizerInterface $sanitizer,
        ?Options $options = null,
    ) {
        $this->inner = new Writer($options);
    }

    public function openToFile(string $outputFilePath): void
    {
        $this->inner->openToFile($outputFilePath);
    }

    public function openToBrowser(string $outputFileName): void
    {
        $this->inner->openToBrowser($outputFileName);
    }

    public function addRow(Row $row): void
    {
        $this->inner->addRow($row);
    }

    public function addRows(array $rows): void
    {
        $this->inner->addRows($rows);
    }

    /**
     * @param  array<int|string, mixed>  $values
     */
    public function writeSanitizedRow(array $values): void
    {
        $this->inner->addRow(Row::fromValues($this->sanitizer->sanitizeRow($values)));
    }

    public function setCreator(string $creator): void
    {
        $this->inner->setCreator($creator);
    }

    public function getWrittenRowCount(): int
    {
        return $this->inner->getWrittenRowCount();
    }

    public function close(): void
    {
        $this->inner->close();
    }
}
