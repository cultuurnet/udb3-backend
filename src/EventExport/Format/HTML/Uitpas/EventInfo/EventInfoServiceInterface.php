<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\EventExport\Format\HTML\Uitpas\EventInfo;

use stdClass;

interface EventInfoServiceInterface
{
    public function getEventInfo(stdClass $event): EventInfo;
}
