<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\Readmodels;

use Broadway\EventHandling\EventListener;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityCleared;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityDeclared;
use CultuurNet\UDB3\EventHandling\DelegateEventHandlingToSpecificMethodTrait;
use CultuurNet\UDB3\Model\ValueObject\Identity\Uuid;

final class BoaCapacityProjector implements EventListener
{
    use DelegateEventHandlingToSpecificMethodTrait;

    public function __construct(private readonly BoaCapacityReadRepository $repository)
    {
    }

    protected function applyMaxDailyCapacityDeclared(MaxDailyCapacityDeclared $maxDailyCapacityDeclared): void
    {
        $this->repository->save(
            new Uuid($maxDailyCapacityDeclared->getEventId()),
            $maxDailyCapacityDeclared->getCapacity()
        );
    }

    protected function applyMaxDailyCapacityCleared(MaxDailyCapacityCleared $maxDailyCapacityCleared): void
    {
        $this->repository->remove(new Uuid($maxDailyCapacityCleared->getEventId()));
    }
}
