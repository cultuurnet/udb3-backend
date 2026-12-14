<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity;

use PHPUnit\Framework\TestCase;

final class BoaCapacityIdTest extends TestCase
{
    private const EVENT_ID = '609a8214-51c9-48c0-903f-840a4f38852f';

    /**
     * @test
     */
    public function it_derives_the_same_id_from_the_same_event(): void
    {
        $this->assertEquals(
            BoaCapacityId::forEvent(self::EVENT_ID),
            BoaCapacityId::forEvent(self::EVENT_ID)
        );
    }

    /**
     * @test
     */
    public function it_never_reuses_the_event_id(): void
    {
        $this->assertNotEquals(self::EVENT_ID, BoaCapacityId::forEvent(self::EVENT_ID)->toString());
    }

    /**
     * @test
     */
    public function it_ignores_the_case_of_the_event_id(): void
    {
        $this->assertEquals(
            BoaCapacityId::forEvent(self::EVENT_ID),
            BoaCapacityId::forEvent(strtoupper(self::EVENT_ID))
        );
    }

    /**
     * @test
     */
    public function it_derives_different_ids_for_different_events(): void
    {
        $this->assertNotEquals(
            BoaCapacityId::forEvent(self::EVENT_ID),
            BoaCapacityId::forEvent('c3a1a4d6-8a5e-4c8c-9b1a-1d2e3f4a5b6c')
        );
    }

    /**
     * @test
     */
    public function it_keeps_the_ids_stable(): void
    {
        // Existing streams in the event store are found through this id, so it must never change.
        $this->assertSame(
            'e5ebc353-ffbc-51e7-9159-9ef63245d624',
            BoaCapacityId::forEvent(self::EVENT_ID)->toString()
        );
    }
}
