<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\Events;

use PHPUnit\Framework\TestCase;

final class MaxDailyCapacityClearedTest extends TestCase
{
    private const EVENT_ID = '609a8214-51c9-48c0-903f-840a4f38852f';

    /**
     * @test
     */
    public function it_can_be_serialized_and_deserialized(): void
    {
        $event = new MaxDailyCapacityCleared(self::EVENT_ID);
        $serialized = ['eventId' => self::EVENT_ID];

        $this->assertSame($serialized, $event->serialize());
        $this->assertEquals($event, MaxDailyCapacityCleared::deserialize($serialized));
    }
}
