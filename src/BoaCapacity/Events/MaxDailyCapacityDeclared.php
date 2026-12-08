<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\Events;

use Broadway\Serializer\Serializable;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use CultuurNet\UDB3\Model\ValueObject\Capacity\CapacityType;

final class MaxDailyCapacityDeclared implements Serializable
{
    public function __construct(
        private readonly string $eventId,
        private readonly Capacity $capacity
    ) {
    }

    public function getEventId(): string
    {
        return $this->eventId;
    }

    public function getCapacity(): Capacity
    {
        return $this->capacity;
    }

    public static function deserialize(array $data): self
    {
        return new self(
            $data['eventId'],
            Capacity::fromType(CapacityType::from($data['capacity']['type']), $data['capacity']['maximum'] ?? null)
        );
    }

    public function serialize(): array
    {
        $capacity = ['type' => $this->capacity->getType()->value];
        if ($this->capacity->getMaximum() !== null) {
            $capacity['maximum'] = $this->capacity->getMaximum();
        }

        return [
            'eventId' => $this->eventId,
            'capacity' => $capacity,
        ];
    }
}
