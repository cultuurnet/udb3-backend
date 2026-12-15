<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\Events;

use Broadway\Serializer\Serializable;

final class MaxDailyCapacityCleared implements Serializable
{
    public function __construct(private readonly string $eventId)
    {
    }

    public function getEventId(): string
    {
        return $this->eventId;
    }

    public static function deserialize(array $data): self
    {
        return new self($data['eventId']);
    }

    public function serialize(): array
    {
        return [
            'eventId' => $this->eventId,
        ];
    }
}
