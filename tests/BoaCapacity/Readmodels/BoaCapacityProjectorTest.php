<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\Readmodels;

use Broadway\Domain\DateTime;
use Broadway\Domain\DomainMessage;
use Broadway\Domain\Metadata;
use CultuurNet\UDB3\BoaCapacity\BoaCapacityId;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityCleared;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityDeclared;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use CultuurNet\UDB3\Model\ValueObject\Identity\Uuid;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class BoaCapacityProjectorTest extends TestCase
{
    private const EVENT_ID = '609a8214-51c9-48c0-903f-840a4f38852f';

    private BoaCapacityReadRepository&MockObject $repository;

    private BoaCapacityProjector $projector;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(BoaCapacityReadRepository::class);
        $this->projector = new BoaCapacityProjector($this->repository);
    }

    /**
     * @test
     */
    public function it_saves_a_declared_max_daily_capacity(): void
    {
        $this->repository->expects($this->once())
            ->method('save')
            ->with(new Uuid(self::EVENT_ID), Capacity::limited(30));

        $this->projector->handle(
            new DomainMessage(
                BoaCapacityId::forEvent(self::EVENT_ID)->toString(),
                0,
                new Metadata(),
                new MaxDailyCapacityDeclared(self::EVENT_ID, Capacity::limited(30)),
                DateTime::now()
            )
        );
    }

    /**
     * @test
     */
    public function it_removes_a_cleared_max_daily_capacity(): void
    {
        $this->repository->expects($this->once())
            ->method('remove')
            ->with(new Uuid(self::EVENT_ID));

        $this->projector->handle(
            new DomainMessage(
                BoaCapacityId::forEvent(self::EVENT_ID)->toString(),
                1,
                new Metadata(),
                new MaxDailyCapacityCleared(self::EVENT_ID),
                DateTime::now()
            )
        );
    }
}
