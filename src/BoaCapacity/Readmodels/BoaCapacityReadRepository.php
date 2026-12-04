<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\Readmodels;

use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use CultuurNet\UDB3\Model\ValueObject\Identity\Uuid;

interface BoaCapacityReadRepository
{
    public function save(Uuid $eventId, Capacity $maxDailyCapacity): void;

    public function remove(Uuid $eventId): void;

    public function find(Uuid $eventId): ?Capacity;
}
