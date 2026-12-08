<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\CommandHandlers;

use Broadway\CommandHandling\CommandHandler;
use Broadway\CommandHandling\Testing\CommandHandlerScenarioTestCase;
use Broadway\EventHandling\EventBus;
use Broadway\EventStore\EventStore;
use CultuurNet\UDB3\BoaCapacity\BoaCapacityId;
use CultuurNet\UDB3\BoaCapacity\BoaCapacityRepository;
use CultuurNet\UDB3\BoaCapacity\Commands\DeclareMaxDailyCapacity;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityCleared;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityDeclared;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;

final class DeclareMaxDailyCapacityHandlerTest extends CommandHandlerScenarioTestCase
{
    private const EVENT_ID = '609a8214-51c9-48c0-903f-840a4f38852f';

    protected function createCommandHandler(EventStore $eventStore, EventBus $eventBus): CommandHandler
    {
        return new DeclareMaxDailyCapacityHandler(new BoaCapacityRepository($eventStore, $eventBus));
    }

    /**
     * @test
     */
    public function it_declares_a_first_max_daily_capacity(): void
    {
        $this->scenario
            ->when(new DeclareMaxDailyCapacity(self::EVENT_ID, Capacity::limited(30)))
            ->then([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
            ]);
    }

    /**
     * @test
     */
    public function it_replaces_a_declared_max_daily_capacity(): void
    {
        $this->scenario
            ->withAggregateId(BoaCapacityId::forEvent(self::EVENT_ID)->toString())
            ->given([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
            ])
            ->when(new DeclareMaxDailyCapacity(self::EVENT_ID, Capacity::unlimited()))
            ->then([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::unlimited()),
            ]);
    }

    /**
     * @test
     */
    public function it_records_nothing_when_the_capacity_is_unchanged(): void
    {
        $this->scenario
            ->withAggregateId(BoaCapacityId::forEvent(self::EVENT_ID)->toString())
            ->given([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
            ])
            ->when(new DeclareMaxDailyCapacity(self::EVENT_ID, Capacity::limited(30)))
            ->then([]);
    }

    /**
     * @test
     */
    public function it_declares_a_max_daily_capacity_again_after_a_clear(): void
    {
        $this->scenario
            ->withAggregateId(BoaCapacityId::forEvent(self::EVENT_ID)->toString())
            ->given([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
                new MaxDailyCapacityCleared(self::EVENT_ID),
            ])
            ->when(new DeclareMaxDailyCapacity(self::EVENT_ID, Capacity::limited(30)))
            ->then([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
            ]);
    }
}
