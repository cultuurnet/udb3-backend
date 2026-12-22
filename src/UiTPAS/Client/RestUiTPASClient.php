<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\UiTPAS\Client;

use CultuurNet\UDB3\Http\ApiProblem\ApiProblem;
use CultuurNet\UDB3\Json;
use CultuurNet\UDB3\UiTPAS\CardSystem\CardSystem;
use CultuurNet\UDB3\UiTPAS\CardSystem\DistributionKey;
use CultuurNet\UDB3\UiTPAS\Reward\Reward;
use CultuurNet\UDB3\UiTPAS\ValueObject\Id;
use CultuurNet\UDB3\User\ManagementToken\ManagementTokenProvider;
use GuzzleHttp\Psr7\Request;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class RestUiTPASClient implements UiTPASClient
{
    private const REWARDS_LIMIT = 2;

    public function __construct(
        private readonly ClientInterface $client,
        private readonly ManagementTokenProvider $tokenProvider,
        private readonly string $apiEndpoint,
        private readonly LoggerInterface $logger
    ) {
    }

    public function getEventCardSystems(string $eventId): array
    {
        $cardSystems = [];
        foreach ($this->getEventCardSystemsData($eventId) as $cardSystemData) {
            // UiTPAS returns every card system linked to the organizer of the event, each with a flag
            // saying whether it is active for this event. Consumers need the full list to know what
            // they can enable, so pass the flag along instead of filtering the disabled ones out.
            $cardSystems[] = (new CardSystem(
                new Id((string) $cardSystemData['id']),
                $cardSystemData['name'],
                ($cardSystemData['enabled'] ?? false) === true
            ))->withDistributionKeys(
                $this->mapDistributionKeys($cardSystemData['manualDistributionKeys'] ?? [])
            );
        }

        return $cardSystems;
    }

    /**
     * @param array<int, array<string, mixed>> $distributionKeysData
     * @return DistributionKey[]
     */
    private function mapDistributionKeys(array $distributionKeysData): array
    {
        $distributionKeys = [];
        foreach ($distributionKeysData as $distributionKeyData) {
            // Same as card systems: expose all of them with their flag.
            $distributionKeys[] = new DistributionKey(
                new Id((string) $distributionKeyData['id']),
                $distributionKeyData['name'] ?? null,
                ($distributionKeyData['enabled'] ?? false) === true
            );
        }

        return $distributionKeys;
    }

    public function addCardSystemToEvent(string $eventId, int $cardSystemId, ?int $distributionKeyId = null): void
    {
        // UiTPAS only supports replacing the whole list, so fetch it, switch our card system on and put it back.
        $cardSystems = $this->getEventCardSystemsData($eventId);

        $found = false;
        foreach ($cardSystems as $index => $cardSystem) {
            if ((int) $cardSystem['id'] !== $cardSystemId) {
                continue;
            }

            $found = true;
            $cardSystems[$index]['enabled'] = true;

            if ($distributionKeyId !== null) {
                $cardSystems[$index] = $this->enableDistributionKey($cardSystems[$index], $distributionKeyId);
            }
        }

        if (!$found) {
            $newCardSystem = ['id' => $cardSystemId, 'enabled' => true];
            if ($distributionKeyId !== null) {
                $newCardSystem['manualDistributionKeys'] = [['id' => $distributionKeyId, 'enabled' => true]];
            }
            $cardSystems[] = $newCardSystem;
        }

        $this->putEventCardSystems($eventId, $cardSystems);
    }

    public function deleteCardSystemFromEvent(string $eventId, int $cardSystemId): void
    {
        // Same as adding, but switch our card system off.
        $cardSystems = $this->getEventCardSystemsData($eventId);

        foreach ($cardSystems as $index => $cardSystem) {
            if ((int) $cardSystem['id'] === $cardSystemId) {
                $cardSystems[$index]['enabled'] = false;
            }
        }

        $this->putEventCardSystems($eventId, $cardSystems);
    }

    public function setCardSystemsForEvent(string $eventId, array $cardSystemIds): void
    {
        try {
            // Enable exactly the given card systems and disable the rest.
            $cardSystems = $this->getEventCardSystemsData($eventId);

            foreach ($cardSystems as $index => $cardSystem) {
                $cardSystems[$index]['enabled'] = in_array((int) $cardSystem['id'], $cardSystemIds, true);
            }

            $existingIds = array_map(static fn (array $cardSystem): int => (int) $cardSystem['id'], $cardSystems);
            foreach (array_diff($cardSystemIds, $existingIds) as $cardSystemId) {
                $cardSystems[] = ['id' => $cardSystemId, 'enabled' => true];
            }

            $this->putEventCardSystems($eventId, $cardSystems);
        } catch (ApiProblem $apiProblem) {
            // The legacy XML endpoint answered 200 for an event it did not know on this route, while the
            // single card system routes answered 404. That inconsistency is kept, so the API did not change
            // for consumers when we moved to the REST API.
        }
    }

    public function getEventCheckinPoints(string $eventId): ?int
    {
        $response = $this->client->sendRequest(
            $this->authenticatedRequest('GET', 'events/' . $eventId . '/settings')
        );

        // UiTPAS answers 403 instead of 404 for an event it does not know, since it cannot check the permission
        // on the organizer of an unknown event. Both mean there are no points to earn for this event.
        if (in_array($response->getStatusCode(), [403, 404], true)) {
            return null;
        }

        if ($response->getStatusCode() !== 200) {
            throw $this->unexpectedStatus($response, 'event settings', ['event_id' => $eventId]);
        }

        $checkinPoints = Json::decodeAssociatively($response->getBody()->getContents())['checkinPoints'] ?? null;

        return $checkinPoints === null ? null : (int) $checkinPoints;
    }

    public function getOrganizerRewards(string $organizerId): array
    {
        // The organizer filter is case-sensitive, so pass the id exactly as UiTdatabank has it.
        // Type and subset are the defaults of UiTPAS, made explicit: points rewards that are published and
        // can be redeemed now, so no expired or welcome rewards. Sort on the most redeemed ones first.
        $query = http_build_query([
            'organizerId' => $organizerId,
            'type' => 'POINTS',
            'subset' => 'ENDUSERS',
            'sort' => '-redeemCount',
            'limit' => self::REWARDS_LIMIT,
        ]);

        $response = $this->client->sendRequest(
            $this->authenticatedRequest('GET', 'rewards?' . $query)
        );

        if ($response->getStatusCode() !== 200) {
            throw $this->unexpectedStatus($response, 'rewards', ['organizer_id' => $organizerId]);
        }

        $data = Json::decodeAssociatively($response->getBody()->getContents());

        return array_map(
            static fn (array $reward): Reward => new Reward($reward['title'], (int) $reward['points']),
            $data['member'] ?? []
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getEventCardSystemsData(string $eventId): array
    {
        $response = $this->client->sendRequest(
            $this->authenticatedRequest('GET', 'events/' . $eventId . '/card-systems')
        );

        // UiTPAS doesn't know this event, which the legacy XML endpoint reported as a 404 as well.
        if ($response->getStatusCode() === 404) {
            throw self::eventNotFoundInUiTPAS($eventId);
        }

        // Throw on other errors so we never overwrite the real list with an empty one.
        if ($response->getStatusCode() !== 200) {
            throw $this->unexpectedStatus($response, 'event card systems', ['event_id' => $eventId]);
        }

        return Json::decodeAssociatively($response->getBody()->getContents());
    }

    /**
     * @param array<string, string> $context
     */
    private function unexpectedStatus(ResponseInterface $response, string $resource, array $context): RuntimeException
    {
        $body = $response->getBody()->getContents();

        $this->logger->error('UiTPAS REST API returned non-200 status code for ' . $resource, $context + [
            'status_code' => $response->getStatusCode(),
            'body' => $body,
        ]);

        return new RuntimeException(
            'UiTPAS REST API returned status code ' . $response->getStatusCode() . ' for ' . $resource . ': ' . $body
        );
    }

    /**
     * @param array<int, array<string, mixed>> $cardSystems
     */
    private function putEventCardSystems(string $eventId, array $cardSystems): void
    {
        $response = $this->client->sendRequest(
            $this->authenticatedRequest(
                'PUT',
                'events/' . $eventId . '/card-systems',
                Json::encode(array_values($cardSystems))
            )
        );

        if ($response->getStatusCode() === 404) {
            throw self::eventNotFoundInUiTPAS($eventId);
        }

        if ($response->getStatusCode() !== 204) {
            throw new RuntimeException(
                'UiTPAS REST API returned status code ' . $response->getStatusCode()
                . ' while updating event card systems: ' . $response->getBody()->getContents()
            );
        }
    }

    private static function eventNotFoundInUiTPAS(string $eventId): ApiProblem
    {
        return ApiProblem::urlNotFound(
            sprintf(
                'Event with id \'%s\' was not found in UiTPAS. Are you sure it is an UiTPAS event?',
                $eventId
            )
        );
    }

    private function authenticatedRequest(string $method, string $path, ?string $body = null): Request
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->tokenProvider->token(),
            'Accept' => 'application/json',
        ];

        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        return new Request($method, $this->apiEndpoint . $path, $headers, $body);
    }

    /**
     * @param array<string, mixed> $cardSystem
     * @return array<string, mixed>
     */
    private function enableDistributionKey(array $cardSystem, int $distributionKeyId): array
    {
        $cardSystem['manualDistributionKeys'] ??= [];

        $found = false;
        foreach ($cardSystem['manualDistributionKeys'] as $index => $distributionKey) {
            if ((int) $distributionKey['id'] === $distributionKeyId) {
                $cardSystem['manualDistributionKeys'][$index]['enabled'] = true;
                $found = true;
            }
        }

        if (!$found) {
            $cardSystem['manualDistributionKeys'][] = ['id' => $distributionKeyId, 'enabled' => true];
        }

        return $cardSystem;
    }
}
