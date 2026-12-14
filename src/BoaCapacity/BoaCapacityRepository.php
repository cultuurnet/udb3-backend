<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity;

use Broadway\EventHandling\EventBus;
use Broadway\EventSourcing\AggregateFactory\PublicConstructorAggregateFactory;
use Broadway\EventSourcing\EventSourcingRepository;
use Broadway\EventStore\EventStore;

final class BoaCapacityRepository extends EventSourcingRepository
{
    public function __construct(
        EventStore $eventStore,
        EventBus $eventBus,
        array $eventStreamDecorators = []
    ) {
        parent::__construct(
            $eventStore,
            $eventBus,
            BoaCapacity::class,
            new PublicConstructorAggregateFactory(),
            $eventStreamDecorators
        );
    }

    public function load($id): BoaCapacity
    {
        $boaCapacity = parent::load($id);

        if (!$boaCapacity instanceof BoaCapacity) {
            throw new \RuntimeException('Expected a BoaCapacity aggregate.');
        }

        return $boaCapacity;
    }
}
