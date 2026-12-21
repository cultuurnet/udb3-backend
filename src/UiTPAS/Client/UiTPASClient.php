<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\UiTPAS\Client;

use CultuurNet\UDB3\UiTPAS\CardSystem\CardSystem;
use CultuurNet\UDB3\UiTPAS\Reward\Reward;

interface UiTPASClient
{
    /**
     * @return CardSystem[]
     */
    public function getEventCardSystems(string $eventId): array;

    public function addCardSystemToEvent(string $eventId, int $cardSystemId, ?int $distributionKeyId = null): void;

    public function deleteCardSystemFromEvent(string $eventId, int $cardSystemId): void;

    /**
     * @param int[] $cardSystemIds
     */
    public function setCardSystemsForEvent(string $eventId, array $cardSystemIds): void;

    /**
     * The points a passholder earns with a checkin, or null when UiTPAS does not know the event.
     */
    public function getEventCheckinPoints(string $eventId): ?int;

    /**
     * The most redeemed points rewards of the organizer that can be redeemed now.
     *
     * @return Reward[]
     */
    public function getOrganizerRewards(string $organizerId): array;
}
