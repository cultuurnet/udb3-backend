<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\Readmodels;

use CultuurNet\UDB3\DBALTestConnectionTrait;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use CultuurNet\UDB3\Model\ValueObject\Identity\Uuid;
use PHPUnit\Framework\TestCase;

final class DBALBoaCapacityReadRepositoryTest extends TestCase
{
    use DBALTestConnectionTrait;

    private DBALBoaCapacityReadRepository $repository;
    private Uuid $eventId;
    private Uuid $otherEventId;

    protected function setUp(): void
    {
        $this->setUpDatabase();
        $this->repository = new DBALBoaCapacityReadRepository($this->getConnection());
        $this->eventId = new Uuid('609a8214-51c9-48c0-903f-840a4f38852f');
        $this->otherEventId = new Uuid('2f1c4e6a-8d4b-4f0e-9d2a-7c3b5e1f0a92');
    }

    /**
     * @test
     */
    public function it_finds_nothing_when_no_capacity_is_declared(): void
    {
        $this->assertNull($this->repository->find($this->eventId));
    }

    /**
     * @test
     */
    public function it_finds_a_limited_capacity(): void
    {
        $this->repository->save($this->eventId, Capacity::limited(30));

        $this->assertEquals(Capacity::limited(30), $this->repository->find($this->eventId));
    }

    /**
     * @test
     */
    public function it_finds_an_unlimited_capacity(): void
    {
        $this->repository->save($this->eventId, Capacity::unlimited());

        $this->assertEquals(Capacity::unlimited(), $this->repository->find($this->eventId));
    }

    /**
     * @test
     */
    public function it_replaces_a_previously_declared_capacity(): void
    {
        $this->repository->save($this->eventId, Capacity::limited(30));
        $this->repository->save($this->eventId, Capacity::unlimited());

        $this->assertEquals(Capacity::unlimited(), $this->repository->find($this->eventId));
    }

    /**
     * @test
     */
    public function it_keeps_the_capacities_of_events_apart(): void
    {
        $this->repository->save($this->eventId, Capacity::limited(30));
        $this->repository->save($this->otherEventId, Capacity::limited(12));

        $this->assertEquals(Capacity::limited(30), $this->repository->find($this->eventId));
        $this->assertEquals(Capacity::limited(12), $this->repository->find($this->otherEventId));
    }

    /**
     * @test
     */
    public function it_removes_only_the_capacity_of_the_given_event(): void
    {
        $this->repository->save($this->eventId, Capacity::limited(30));
        $this->repository->save($this->otherEventId, Capacity::limited(12));

        $this->repository->remove($this->eventId);

        $this->assertNull($this->repository->find($this->eventId));
        $this->assertEquals(Capacity::limited(12), $this->repository->find($this->otherEventId));
    }

    /**
     * @test
     */
    public function it_removes_nothing_when_no_capacity_is_declared(): void
    {
        $this->repository->remove($this->eventId);

        $this->assertNull($this->repository->find($this->eventId));
    }
}
