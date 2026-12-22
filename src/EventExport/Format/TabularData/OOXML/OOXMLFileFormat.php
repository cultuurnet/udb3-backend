<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\EventExport\Format\TabularData\OOXML;

use CultuurNet\UDB3\EventExport\CalendarSummary\CalendarSummaryRepositoryInterface;
use CultuurNet\UDB3\EventExport\DeparturePlaces\DeparturePlaceResolver;
use CultuurNet\UDB3\EventExport\FileFormatInterface;
use CultuurNet\UDB3\EventExport\Format\TabularData\TabularDataFileWriter;

class OOXMLFileFormat implements FileFormatInterface
{
    /**
     * @var string[]
     */
    private ?array $include;

    protected ?CalendarSummaryRepositoryInterface $calendarSummaryRepository;

    private ?DeparturePlaceResolver $departurePlaceResolver;

    /**
     * @param string[]|null                      $include
     */
    public function __construct(
        ?array $include = null,
        ?CalendarSummaryRepositoryInterface $calendarSummaryRepository = null,
        ?DeparturePlaceResolver $departurePlaceResolver = null
    ) {
        $this->include = $include;
        $this->calendarSummaryRepository = $calendarSummaryRepository;
        $this->departurePlaceResolver = $departurePlaceResolver;
    }

    public function getFileNameExtension(): string
    {
        return 'xlsx';
    }

    public function getWriter(): TabularDataFileWriter
    {
        return new TabularDataFileWriter(
            new OOXMLFileWriterFactory(),
            $this->include,
            $this->calendarSummaryRepository,
            $this->departurePlaceResolver
        );
    }
}
