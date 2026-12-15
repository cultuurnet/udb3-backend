<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity;

use Broadway\EventSourcing\EventSourcedAggregateRoot;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityCleared;
use CultuurNet\UDB3\BoaCapacity\Events\MaxDailyCapacityDeclared;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;

/**
 * The capacity of an event as declared for BOA reporting. Kept apart from the event aggregate, so none of the event's
 * outlets (JSON-LD, search, exports, AMQP) can ever pick it up.
 *
 * Deleting the event doesn't clear the capacity: events are only soft-deleted, and the capacity stays available for
 * reporting.
 */
final class BoaCapacity extends EventSourcedAggregateRoot
{
    private string $id;
    private string $eventId;
    private ?Capacity $maxDailyCapacity = null;

    public function getAggregateRootId(): string
    {
        return $this->id;
    }

    public static function forEvent(string $eventId, Capacity $maxDailyCapacity): self
    {
        $boaCapacity = new self();
        $boaCapacity->apply(new MaxDailyCapacityDeclared($eventId, $maxDailyCapacity));

        return $boaCapacity;
    }

    public function declareMaxDailyCapacity(Capacity $maxDailyCapacity): void
    {
        if ($this->maxDailyCapacity !== null && $this->maxDailyCapacity->sameAs($maxDailyCapacity)) {
            return;
        }

        $this->apply(new MaxDailyCapacityDeclared($this->eventId, $maxDailyCapacity));
    }

    public function clearMaxDailyCapacity(): void
    {
        if ($this->maxDailyCapacity === null) {
            return;
        }

        $this->apply(new MaxDailyCapacityCleared($this->eventId));
    }

    protected function applyMaxDailyCapacityDeclared(MaxDailyCapacityDeclared $maxDailyCapacityDeclared): void
    {
        $this->eventId = $maxDailyCapacityDeclared->getEventId();
        $this->id = BoaCapacityId::forEvent($this->eventId)->toString();
        $this->maxDailyCapacity = $maxDailyCapacityDeclared->getCapacity();
    }

    protected function applyMaxDailyCapacityCleared(MaxDailyCapacityCleared $maxDailyCapacityCleared): void
    {
        $this->maxDailyCapacity = null;
    }
}
