<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\Readmodels;

use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use CultuurNet\UDB3\Model\ValueObject\Capacity\CapacityType;
use CultuurNet\UDB3\Model\ValueObject\Identity\Uuid;
use Doctrine\DBAL\Connection;

final class DBALBoaCapacityReadRepository implements BoaCapacityReadRepository
{
    private const TABLE = 'boa_capacities';

    public function __construct(private readonly Connection $connection)
    {
    }

    public function save(Uuid $eventId, Capacity $maxDailyCapacity): void
    {
        $this->connection->transactional(
            function (Connection $connection) use ($eventId, $maxDailyCapacity): void {
                $connection->delete(self::TABLE, ['event_id' => $eventId->toString()]);
                $connection->insert(
                    self::TABLE,
                    [
                        'event_id' => $eventId->toString(),
                        'capacity_type' => $maxDailyCapacity->getType()->value,
                        'maximum' => $maxDailyCapacity->getMaximum(),
                    ]
                );
            }
        );
    }

    public function remove(Uuid $eventId): void
    {
        $this->connection->delete(self::TABLE, ['event_id' => $eventId->toString()]);
    }

    public function find(Uuid $eventId): ?Capacity
    {
        $row = $this->connection->createQueryBuilder()
            ->select('capacity_type', 'maximum')
            ->from(self::TABLE)
            ->where('event_id = :eventId')
            ->setParameter(':eventId', $eventId->toString())
            ->execute()
            ->fetchAssociative();

        if ($row === false) {
            return null;
        }

        return CapacityType::from($row['capacity_type']) === CapacityType::Limited
            ? Capacity::limited((int) $row['maximum'])
            : Capacity::unlimited();
    }
}
