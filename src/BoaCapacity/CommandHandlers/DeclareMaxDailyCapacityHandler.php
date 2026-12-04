<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\CommandHandlers;

use Broadway\CommandHandling\CommandHandler;
use Broadway\Repository\AggregateNotFoundException;
use CultuurNet\UDB3\BoaCapacity\BoaCapacity;
use CultuurNet\UDB3\BoaCapacity\BoaCapacityId;
use CultuurNet\UDB3\BoaCapacity\BoaCapacityRepository;
use CultuurNet\UDB3\BoaCapacity\Commands\DeclareMaxDailyCapacity;

final class DeclareMaxDailyCapacityHandler implements CommandHandler
{
    public function __construct(private readonly BoaCapacityRepository $boaCapacityRepository)
    {
    }

    public function handle($command): void
    {
        if (!$command instanceof DeclareMaxDailyCapacity) {
            return;
        }

        try {
            $boaCapacity = $this->boaCapacityRepository->load(
                BoaCapacityId::forEvent($command->eventId)->toString()
            );
            $boaCapacity->declareMaxDailyCapacity($command->capacity);
        } catch (AggregateNotFoundException) {
            $boaCapacity = BoaCapacity::forEvent($command->eventId, $command->capacity);
        }

        $this->boaCapacityRepository->save($boaCapacity);
    }
}
