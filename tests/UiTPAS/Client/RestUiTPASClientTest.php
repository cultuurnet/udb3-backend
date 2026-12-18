<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\UiTPAS\Client;

use CultuurNet\UDB3\Http\ApiProblem\ApiProblem;
use CultuurNet\UDB3\Json;
use CultuurNet\UDB3\UiTPAS\Reward\Reward;
use CultuurNet\UDB3\User\ManagementToken\ManagementTokenProvider;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class RestUiTPASClientTest extends TestCase
{
    private MockHandler $mockHandler;

    private function createClient(LoggerInterface $logger): RestUiTPASClient
    {
        $this->mockHandler = new MockHandler();
        $httpClient = new Client(['handler' => HandlerStack::create($this->mockHandler)]);

        $tokenProvider = $this->createMock(ManagementTokenProvider::class);
        $tokenProvider->method('token')->willReturn('token-abc');

        return new RestUiTPASClient($httpClient, $tokenProvider, 'https://uitpas-test.publiq.be/', $logger);
    }

    /**
     * @test
     */
    public function it_maps_event_card_systems_and_sends_a_bearer_token(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                ['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => true],
                ['id' => 8, 'name' => 'UiTPAS Gent', 'enabled' => true],
            ]))
        );

        $cardSystems = $client->getEventCardSystems('event-id-1');

        $this->assertCount(2, $cardSystems);
        $this->assertEquals('1', $cardSystems[0]->getId()->toNative());
        $this->assertEquals('UiTPAS Dender', $cardSystems[0]->getName());
        $this->assertEquals([], $cardSystems[0]->getDistributionKeys());
        $this->assertEquals('8', $cardSystems[1]->getId()->toNative());

        $request = $this->mockHandler->getLastRequest();
        $this->assertEquals(
            'https://uitpas-test.publiq.be/events/event-id-1/card-systems',
            (string) $request->getUri()
        );
        $this->assertEquals('Bearer token-abc', $request->getHeaderLine('Authorization'));
    }

    /**
     * @test
     */
    public function it_maps_manual_distribution_keys_including_keys_without_a_name(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                [
                    'id' => 1,
                    'name' => 'UiTPAS Dender',
                    'enabled' => true,
                    'manualDistributionKeys' => [
                        ['id' => 123, 'name' => '3 euro per dag', 'enabled' => true],
                        ['id' => 456, 'enabled' => true],
                    ],
                ],
            ]))
        );

        $distributionKeys = $client->getEventCardSystems('event-id-1')[0]->getDistributionKeys();

        $this->assertCount(2, $distributionKeys);
        $this->assertEquals('123', $distributionKeys[0]->getId()->toNative());
        $this->assertEquals('3 euro per dag', $distributionKeys[0]->getName());
        $this->assertEquals('456', $distributionKeys[1]->getId()->toNative());
        $this->assertNull($distributionKeys[1]->getName());
    }

    /**
     * @test
     */
    public function it_keeps_disabled_card_systems_with_their_flag(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                ['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => true],
                ['id' => 8, 'name' => 'UiTPAS Gent', 'enabled' => false],
            ]))
        );

        $cardSystems = $client->getEventCardSystems('event-id-1');

        $this->assertCount(2, $cardSystems);
        $this->assertEquals('1', $cardSystems[0]->getId()->toNative());
        $this->assertTrue($cardSystems[0]->isEnabled());
        $this->assertEquals('8', $cardSystems[1]->getId()->toNative());
        $this->assertFalse($cardSystems[1]->isEnabled());
    }

    /**
     * @test
     */
    public function it_keeps_disabled_distribution_keys_with_their_flag(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                [
                    'id' => 1,
                    'name' => 'UiTPAS Dender',
                    'enabled' => true,
                    'manualDistributionKeys' => [
                        ['id' => 123, 'name' => '3 euro per dag', 'enabled' => true],
                        ['id' => 456, 'name' => '5 euro per dag', 'enabled' => false],
                    ],
                ],
            ]))
        );

        $distributionKeys = $client->getEventCardSystems('event-id-1')[0]->getDistributionKeys();

        $this->assertCount(2, $distributionKeys);
        $this->assertEquals('123', $distributionKeys[0]->getId()->toNative());
        $this->assertTrue($distributionKeys[0]->isEnabled());
        $this->assertEquals('456', $distributionKeys[1]->getId()->toNative());
        $this->assertFalse($distributionKeys[1]->isEnabled());
    }

    /**
     * @test
     */
    public function it_throws_a_not_found_api_problem_when_uitpas_does_not_know_the_event(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(new Response(404, [], ''));

        $this->expectException(ApiProblem::class);
        $this->expectExceptionMessage('Not Found');

        $client->getEventCardSystems('unknown-event');
    }

    /**
     * @test
     */
    public function it_does_not_throw_when_setting_card_systems_on_an_event_uitpas_does_not_know(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(new Response(404, [], ''));

        // Matches the legacy XML endpoint, which answered 200 on this route
        $this->expectNotToPerformAssertions();

        $client->setCardSystemsForEvent('unknown-event', [8]);
    }

    /**
     * @test
     */
    public function it_throws_when_adding_a_card_system_to_an_event_uitpas_does_not_know(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(new Response(404, [], ''));

        $this->expectException(ApiProblem::class);
        $this->expectExceptionMessage('Not Found');

        $client->addCardSystemToEvent('unknown-event', 8);
    }

    /**
     * @test
     */
    public function it_throws_when_deleting_a_card_system_from_an_event_uitpas_does_not_know(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(new Response(404, [], ''));

        $this->expectException(ApiProblem::class);
        $this->expectExceptionMessage('Not Found');

        $client->deleteCardSystemFromEvent('unknown-event', 8);
    }

    /**
     * @test
     */
    public function it_logs_and_throws_on_an_unexpected_status(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $client = $this->createClient($logger);
        $this->mockHandler->append(new Response(500, [], 'boom'));

        $this->expectException(\RuntimeException::class);
        $client->getEventCardSystems('event-id-1');
    }

    /**
     * @test
     */
    public function it_enables_an_existing_card_system_and_puts_back_the_full_list(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                ['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => false],
                ['id' => 8, 'name' => 'UiTPAS Gent', 'enabled' => true],
            ])),
            new Response(204, [], '')
        );

        $client->addCardSystemToEvent('event-id-1', 1);

        $request = $this->mockHandler->getLastRequest();
        $this->assertEquals('PUT', $request->getMethod());
        $this->assertEquals(
            'https://uitpas-test.publiq.be/events/event-id-1/card-systems',
            (string) $request->getUri()
        );
        $this->assertEquals('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertEquals('Bearer token-abc', $request->getHeaderLine('Authorization'));
        $this->assertEquals(
            [
                ['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => true],
                ['id' => 8, 'name' => 'UiTPAS Gent', 'enabled' => true],
            ],
            Json::decodeAssociatively((string) $request->getBody())
        );
    }

    /**
     * @test
     */
    public function it_enables_a_distribution_key_on_the_card_system(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                [
                    'id' => 1,
                    'name' => 'UiTPAS Dender',
                    'enabled' => false,
                    'manualDistributionKeys' => [
                        ['id' => 123, 'name' => '3 euro per dag', 'enabled' => false],
                    ],
                ],
            ])),
            new Response(204, [], '')
        );

        $client->addCardSystemToEvent('event-id-1', 1, 123);

        $body = Json::decodeAssociatively((string) $this->mockHandler->getLastRequest()->getBody());
        $this->assertTrue($body[0]['enabled']);
        $this->assertTrue($body[0]['manualDistributionKeys'][0]['enabled']);
    }

    /**
     * @test
     */
    public function it_appends_a_card_system_that_is_not_yet_in_the_list(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([])),
            new Response(204, [], '')
        );

        $client->addCardSystemToEvent('event-id-1', 5, 99);

        $body = Json::decodeAssociatively((string) $this->mockHandler->getLastRequest()->getBody());
        $this->assertEquals(
            [
                [
                    'id' => 5,
                    'enabled' => true,
                    'manualDistributionKeys' => [['id' => 99, 'enabled' => true]],
                ],
            ],
            $body
        );
    }

    /**
     * @test
     */
    public function it_throws_when_reading_the_current_card_systems_fails(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(new Response(500, [], 'boom'));

        $this->expectException(\RuntimeException::class);
        $client->addCardSystemToEvent('event-id-1', 1);
    }

    /**
     * @test
     */
    public function it_throws_when_the_update_fails(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => false]])),
            new Response(400, [], 'invalid-card-system')
        );

        $this->expectException(\RuntimeException::class);
        $client->addCardSystemToEvent('event-id-1', 1);
    }

    /**
     * @test
     */
    public function it_disables_an_existing_card_system_and_puts_back_the_full_list(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                ['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => true],
                ['id' => 8, 'name' => 'UiTPAS Gent', 'enabled' => true],
            ])),
            new Response(204, [], '')
        );

        $client->deleteCardSystemFromEvent('event-id-1', 1);

        $request = $this->mockHandler->getLastRequest();
        $this->assertEquals('PUT', $request->getMethod());
        $this->assertEquals(
            'https://uitpas-test.publiq.be/events/event-id-1/card-systems',
            (string) $request->getUri()
        );
        $this->assertEquals(
            [
                ['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => false],
                ['id' => 8, 'name' => 'UiTPAS Gent', 'enabled' => true],
            ],
            Json::decodeAssociatively((string) $request->getBody())
        );
    }

    /**
     * @test
     */
    public function it_puts_back_the_unchanged_list_when_deleting_a_card_system_that_is_not_present(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                ['id' => 8, 'name' => 'UiTPAS Gent', 'enabled' => true],
            ])),
            new Response(204, [], '')
        );

        $client->deleteCardSystemFromEvent('event-id-1', 1);

        $this->assertEquals(
            [
                ['id' => 8, 'name' => 'UiTPAS Gent', 'enabled' => true],
            ],
            Json::decodeAssociatively((string) $this->mockHandler->getLastRequest()->getBody())
        );
    }

    /**
     * @test
     */
    public function it_enables_the_given_card_systems_and_disables_the_rest(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                ['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => true],
                ['id' => 8, 'name' => 'UiTPAS Gent', 'enabled' => false],
            ])),
            new Response(204, [], '')
        );

        $client->setCardSystemsForEvent('event-id-1', [8]);

        $this->assertEquals(
            [
                ['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => false],
                ['id' => 8, 'name' => 'UiTPAS Gent', 'enabled' => true],
            ],
            Json::decodeAssociatively((string) $this->mockHandler->getLastRequest()->getBody())
        );
    }

    /**
     * @test
     */
    public function it_appends_card_systems_that_are_not_yet_in_the_list_when_setting(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                ['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => true],
            ])),
            new Response(204, [], '')
        );

        $client->setCardSystemsForEvent('event-id-1', [5]);

        $this->assertEquals(
            [
                ['id' => 1, 'name' => 'UiTPAS Dender', 'enabled' => false],
                ['id' => 5, 'enabled' => true],
            ],
            Json::decodeAssociatively((string) $this->mockHandler->getLastRequest()->getBody())
        );
    }

    /**
     * @test
     */
    public function it_returns_the_checkin_points_of_an_event(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode(['id' => 'event-id-1', 'checkinPoints' => 3]))
        );

        $this->assertSame(3, $client->getEventCheckinPoints('event-id-1'));

        $request = $this->mockHandler->getLastRequest();
        $this->assertEquals('GET', $request->getMethod());
        $this->assertEquals(
            'https://uitpas-test.publiq.be/events/event-id-1/settings',
            (string) $request->getUri()
        );
        $this->assertEquals('Bearer token-abc', $request->getHeaderLine('Authorization'));
    }

    /**
     * @test
     * @dataProvider unknownEventStatusCodes
     */
    public function it_returns_no_checkin_points_for_an_event_uitpas_does_not_know(int $statusCode): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(new Response($statusCode, [], ''));

        $this->assertNull($client->getEventCheckinPoints('unknown-event'));
    }

    public static function unknownEventStatusCodes(): array
    {
        return [
            'not found' => [404],
            'forbidden' => [403],
        ];
    }

    /**
     * @test
     */
    public function it_returns_no_checkin_points_when_uitpas_leaves_them_out(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(new Response(200, [], Json::encode(['id' => 'event-id-1'])));

        $this->assertNull($client->getEventCheckinPoints('event-id-1'));
    }

    /**
     * @test
     */
    public function it_logs_and_throws_when_reading_the_event_settings_fails(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')->with(
            'UiTPAS REST API returned non-200 status code for event settings',
            ['event_id' => 'event-id-1', 'status_code' => 500, 'body' => 'boom']
        );

        $client = $this->createClient($logger);
        $this->mockHandler->append(new Response(500, [], 'boom'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('UiTPAS REST API returned status code 500 for event settings: boom');
        $client->getEventCheckinPoints('event-id-1');
    }

    /**
     * @test
     */
    public function it_returns_the_rewards_of_an_organizer(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode([
                'totalItems' => 9,
                'member' => [
                    ['id' => '376', 'title' => 'Gratis koffie', 'type' => 'POINTS', 'points' => 1],
                    ['id' => '377', 'title' => 'Korting op een ticket', 'type' => 'POINTS', 'points' => 10],
                ],
            ]))
        );

        $rewards = $client->getOrganizerRewards('31413BDF-DFC7-7A9F-10403618C2816E44');

        $this->assertEquals(
            [
                new Reward('Gratis koffie', 1),
                new Reward('Korting op een ticket', 10),
            ],
            $rewards
        );

        $request = $this->mockHandler->getLastRequest();
        $this->assertEquals('GET', $request->getMethod());
        $this->assertEquals(
            'https://uitpas-test.publiq.be/rewards?organizerId=31413BDF-DFC7-7A9F-10403618C2816E44&type=POINTS&subset=ENDUSERS&sort=-redeemCount&limit=2',
            (string) $request->getUri()
        );
        $this->assertEquals('Bearer token-abc', $request->getHeaderLine('Authorization'));
    }

    /**
     * @test
     */
    public function it_returns_no_rewards_for_an_organizer_without_rewards(): void
    {
        $client = $this->createClient(new NullLogger());
        $this->mockHandler->append(
            new Response(200, [], Json::encode(['totalItems' => 0, 'member' => []]))
        );

        $this->assertSame([], $client->getOrganizerRewards('organizer-id-1'));
    }

    /**
     * @test
     */
    public function it_logs_and_throws_when_searching_the_rewards_fails(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')->with(
            'UiTPAS REST API returned non-200 status code for rewards',
            ['organizer_id' => 'organizer-id-1', 'status_code' => 500, 'body' => 'boom']
        );

        $client = $this->createClient($logger);
        $this->mockHandler->append(new Response(500, [], 'boom'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('UiTPAS REST API returned status code 500 for rewards: boom');
        $client->getOrganizerRewards('organizer-id-1');
    }
}
