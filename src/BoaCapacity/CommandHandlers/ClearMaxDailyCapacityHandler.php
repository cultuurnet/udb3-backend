<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\CommandHandlers;

use Broadway\CommandHandling\CommandHandler;
use Broadway\Repository\AggregateNotFoundException;
use CultuurNet\UDB3\BoaCapacity\BoaCapacityId;
use CultuurNet\UDB3\BoaCapacity\BoaCapacityRepository;
use CultuurNet\UDB3\BoaCapacity\Commands\ClearMaxDailyCapacity;

final class ClearMaxDailyCapacityHandler implements CommandHandler
{
    public function __construct(private readonly BoaCapacityRepository $boaCapacityRepository)
    {
    }

    public function handle($command): void
    {
        if (!$command instanceof ClearMaxDailyCapacity) {
            return;
        }

        try {
            $boaCapacity = $this->boaCapacityRepository->load(
                BoaCapacityId::forEvent($command->eventId)->toString()
            );
        } catch (AggregateNotFoundException) {
            // Nothing was ever declared, so there is nothing to clear.
            return;
        }

        $boaCapacity->clearMaxDailyCapacity();

        $this->boaCapacityRepository->save($boaCapacity);
    }
}
