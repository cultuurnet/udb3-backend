<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\Events;

use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use PHPUnit\Framework\TestCase;

final class MaxDailyCapacityDeclaredTest extends TestCase
{
    private const EVENT_ID = '609a8214-51c9-48c0-903f-840a4f38852f';

    /**
     * @test
     * @dataProvider serializationProvider
     */
    public function it_can_be_serialized_and_deserialized(MaxDailyCapacityDeclared $event, array $serialized): void
    {
        $this->assertSame($serialized, $event->serialize());
        $this->assertEquals($event, MaxDailyCapacityDeclared::deserialize($serialized));
    }

    public function serializationProvider(): array
    {
        return [
            'limited' => [
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
                [
                    'eventId' => self::EVENT_ID,
                    'capacity' => ['type' => 'limited', 'maximum' => 30],
                ],
            ],
            'unlimited' => [
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::unlimited()),
                [
                    'eventId' => self::EVENT_ID,
                    'capacity' => ['type' => 'unlimited'],
                ],
            ],
        ];
    }
}
