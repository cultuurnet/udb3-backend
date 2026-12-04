<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity;

use CultuurNet\UDB3\Model\ValueObject\Identity\Uuid;
/** @phpstan-ignore-next-line */
use Ramsey\Uuid\Uuid as RamseyUuid;

/**
 * Every event has at most one BOA capacity aggregate. Its id is derived from the event id, so it never collides with
 * the event's own stream in the event store and needs no lookup table.
 */
final class BoaCapacityId
{
    /**
     * Fixed namespace for the UUIDv5 ids. Changing it would orphan every existing BOA capacity stream.
     */
    private const NAMESPACE = 'c46fcda0-67c8-4cf8-b158-f688d859fcea';

    public static function forEvent(string $eventId): Uuid
    {
        return new Uuid(RamseyUuid::uuid5(self::NAMESPACE, strtolower($eventId))->toString());
    }
}
