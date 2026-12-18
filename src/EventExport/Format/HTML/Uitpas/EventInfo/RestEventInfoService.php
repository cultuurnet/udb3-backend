<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\EventExport\Format\HTML\Uitpas\EventInfo;

use CultuurNet\UDB3\EventExport\Format\HTML\Uitpas\Event\EventAdvantage;
use CultuurNet\UDB3\UiTPAS\Client\UiTPASClient;
use CultuurNet\UDB3\UiTPAS\Reward\Reward;
use Psr\Log\LoggerInterface;
use stdClass;
use Throwable;

final class RestEventInfoService implements EventInfoServiceInterface
{
    /**
     * An export runs in its own worker process, so this cache lives as long as one export.
     *
     * @var array<string, string[]>
     */
    private array $promotionsPerOrganizer = [];

    public function __construct(
        private readonly UiTPASClient $uitpasClient,
        private readonly LoggerInterface $logger
    ) {
    }

    public function getEventInfo(stdClass $event): EventInfo
    {
        $eventId = self::idFromIri($event->{'@id'});

        // A failing UiTPAS call leaves the UiTPAS info out, it never fails the whole export.
        try {
            $checkinPoints = $this->uitpasClient->getEventCheckinPoints($eventId);
        } catch (Throwable $exception) {
            $this->logger->warning('Could not read the UiTPAS checkin points of event ' . $eventId, [
                'exception' => $exception,
            ]);
            return new EventInfo([], []);
        }

        // The export only shows the promotions together with the points, so skip them for an event without points.
        if ($checkinPoints === null || $checkinPoints <= 0) {
            return new EventInfo([], []);
        }

        $organizerIri = $event->organizer->{'@id'} ?? null;
        $promotions = is_string($organizerIri) ? $this->getPromotions(self::idFromIri($organizerIri)) : [];

        return new EventInfo([EventAdvantage::pointCollecting()], $promotions);
    }

    /**
     * @return string[]
     */
    private function getPromotions(string $organizerId): array
    {
        if (!array_key_exists($organizerId, $this->promotionsPerOrganizer)) {
            try {
                $rewards = $this->uitpasClient->getOrganizerRewards($organizerId);
            } catch (Throwable $exception) {
                $this->logger->warning('Could not read the UiTPAS rewards of organizer ' . $organizerId, [
                    'exception' => $exception,
                ]);
                $rewards = [];
            }

            $this->promotionsPerOrganizer[$organizerId] = array_map(self::formatReward(...), $rewards);
        }

        return $this->promotionsPerOrganizer[$organizerId];
    }

    private static function formatReward(Reward $reward): string
    {
        // A reward without points is a plain UiTPAS discount, so there are no points to mention.
        if ($reward->getPoints() === 0) {
            return $reward->getTitle();
        }

        return sprintf(
            '%s (%d %s)',
            $reward->getTitle(),
            $reward->getPoints(),
            $reward->getPoints() === 1 ? 'pt' : 'ptn'
        );
    }

    private static function idFromIri(string $iri): string
    {
        $parts = explode('/', rtrim($iri, '/'));
        return (string) end($parts);
    }
}
