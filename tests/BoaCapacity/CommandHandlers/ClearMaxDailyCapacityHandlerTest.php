<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\CommandHandlers;

use Broadway\CommandHandling\CommandHandler;
use Broadway\CommandHandling\Testing\CommandHandlerScenarioTestCase;
use Broadway\EventHandling\EventBus;
use Broadway\EventStore\EventStore;
use CultuurNet\UDB3\BoaCapacity\BoaCapacityId;
use CultuurNet\UDB3\BoaCapacity\BoaCapacityRepository;
use CultuurNet\UDB3\BoaCapacity\Commands\ClearMaxDailyCapacity;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityCleared;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityDeclared;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;

final class ClearMaxDailyCapacityHandlerTest extends CommandHandlerScenarioTestCase
{
    private const EVENT_ID = '609a8214-51c9-48c0-903f-840a4f38852f';

    protected function createCommandHandler(EventStore $eventStore, EventBus $eventBus): CommandHandler
    {
        return new ClearMaxDailyCapacityHandler(new BoaCapacityRepository($eventStore, $eventBus));
    }

    /**
     * @test
     */
    public function it_clears_a_declared_max_daily_capacity(): void
    {
        $this->scenario
            ->withAggregateId(BoaCapacityId::forEvent(self::EVENT_ID)->toString())
            ->given([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
            ])
            ->when(new ClearMaxDailyCapacity(self::EVENT_ID))
            ->then([
                new MaxDailyCapacityCleared(self::EVENT_ID),
            ]);
    }

    /**
     * @test
     */
    public function it_records_nothing_when_nothing_was_ever_declared(): void
    {
        $this->scenario
            ->when(new ClearMaxDailyCapacity(self::EVENT_ID))
            ->then([]);
    }

    /**
     * @test
     */
    public function it_records_nothing_when_the_capacity_is_already_cleared(): void
    {
        $this->scenario
            ->withAggregateId(BoaCapacityId::forEvent(self::EVENT_ID)->toString())
            ->given([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
                new MaxDailyCapacityCleared(self::EVENT_ID),
            ])
            ->when(new ClearMaxDailyCapacity(self::EVENT_ID))
            ->then([]);
    }
}
