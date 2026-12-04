<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity;

use Broadway\EventSourcing\Testing\AggregateRootScenarioTestCase;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityCleared;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityDeclared;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;

final class BoaCapacityTest extends AggregateRootScenarioTestCase
{
    private const EVENT_ID = '609a8214-51c9-48c0-903f-840a4f38852f';

    protected function getAggregateRootClass(): string
    {
        return BoaCapacity::class;
    }

    /**
     * @test
     */
    public function it_declares_a_first_max_daily_capacity(): void
    {
        $this->scenario
            ->when(fn () => BoaCapacity::forEvent(self::EVENT_ID, Capacity::limited(30)))
            ->then([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
            ]);
    }

    /**
     * @test
     */
    public function it_uses_an_id_derived_from_the_event(): void
    {
        $boaCapacity = BoaCapacity::forEvent(self::EVENT_ID, Capacity::unlimited());

        $this->assertSame(
            BoaCapacityId::forEvent(self::EVENT_ID)->toString(),
            $boaCapacity->getAggregateRootId()
        );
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
            ->when(fn (BoaCapacity $boaCapacity) => $boaCapacity->declareMaxDailyCapacity(Capacity::unlimited()))
            ->then([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::unlimited()),
            ]);
    }

    /**
     * @test
     */
    public function it_records_nothing_when_the_same_max_daily_capacity_is_declared(): void
    {
        $this->scenario
            ->withAggregateId(BoaCapacityId::forEvent(self::EVENT_ID)->toString())
            ->given([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
            ])
            ->when(fn (BoaCapacity $boaCapacity) => $boaCapacity->declareMaxDailyCapacity(Capacity::limited(30)))
            ->then([]);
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
            ->when(fn (BoaCapacity $boaCapacity) => $boaCapacity->clearMaxDailyCapacity())
            ->then([
                new MaxDailyCapacityCleared(self::EVENT_ID),
            ]);
    }

    /**
     * @test
     */
    public function it_records_nothing_when_a_cleared_max_daily_capacity_is_cleared_again(): void
    {
        $this->scenario
            ->withAggregateId(BoaCapacityId::forEvent(self::EVENT_ID)->toString())
            ->given([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
                new MaxDailyCapacityCleared(self::EVENT_ID),
            ])
            ->when(fn (BoaCapacity $boaCapacity) => $boaCapacity->clearMaxDailyCapacity())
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
            ->when(fn (BoaCapacity $boaCapacity) => $boaCapacity->declareMaxDailyCapacity(Capacity::limited(30)))
            ->then([
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
            ]);
    }
}
