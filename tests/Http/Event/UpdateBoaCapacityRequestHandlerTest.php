<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Http\Event;

use Broadway\CommandHandling\Testing\TraceableCommandBus;
use CultuurNet\UDB3\BoaCapacity\Commands\DeclareMaxDailyCapacity;
use CultuurNet\UDB3\Http\ApiProblem\ApiProblem;
use CultuurNet\UDB3\Http\ApiProblem\AssertApiProblemTrait;
use CultuurNet\UDB3\Http\ApiProblem\SchemaError;
use CultuurNet\UDB3\Http\Request\Psr7RequestBuilder;
use CultuurNet\UDB3\Json;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use CultuurNet\UDB3\ReadModel\InMemoryDocumentRepository;
use CultuurNet\UDB3\ReadModel\JsonDocument;
use PHPUnit\Framework\TestCase;

final class UpdateBoaCapacityRequestHandlerTest extends TestCase
{
    use AssertApiProblemTrait;

    private const EVENT_ID = '609a8214-51c9-48c0-903f-840a4f38852f';

    private TraceableCommandBus $commandBus;

    private InMemoryDocumentRepository $eventDocumentRepository;

    private UpdateBoaCapacityRequestHandler $handler;

    private Psr7RequestBuilder $psr7RequestBuilder;

    protected function setUp(): void
    {
        $this->commandBus = new TraceableCommandBus();
        $this->eventDocumentRepository = new InMemoryDocumentRepository();
        $this->eventDocumentRepository->save(
            new JsonDocument(self::EVENT_ID, Json::encode(['@id' => self::EVENT_ID, 'workflowStatus' => 'DRAFT']))
        );
        $this->handler = new UpdateBoaCapacityRequestHandler(
            $this->commandBus,
            new BoaCapacityEventGuard($this->eventDocumentRepository)
        );
        $this->psr7RequestBuilder = new Psr7RequestBuilder();
        $this->commandBus->record();
    }

    /**
     * @test
     * @dataProvider validBodyProvider
     */
    public function it_declares_a_max_daily_capacity(array $body, Capacity $expectedCapacity): void
    {
        $request = $this->psr7RequestBuilder
            ->withRouteParameter('eventId', self::EVENT_ID)
            ->withJsonBodyFromArray($body)
            ->build('PUT');

        $response = $this->handler->handle($request);

        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEquals(
            [new DeclareMaxDailyCapacity(self::EVENT_ID, $expectedCapacity)],
            $this->commandBus->getRecordedCommands()
        );
    }

    public function validBodyProvider(): array
    {
        return [
            'limited' => [
                ['measure' => 'maxDailyCapacity', 'capacity' => ['type' => 'limited', 'maximum' => 30]],
                Capacity::limited(30),
            ],
            'unlimited' => [
                ['measure' => 'maxDailyCapacity', 'capacity' => ['type' => 'unlimited']],
                Capacity::unlimited(),
            ],
        ];
    }

    /**
     * @test
     * @dataProvider invalidBodyProvider
     */
    public function it_throws_an_api_problem_for_an_invalid_body(string $body, ApiProblem $expectedApiProblem): void
    {
        $request = $this->psr7RequestBuilder
            ->withRouteParameter('eventId', self::EVENT_ID)
            ->withBodyFromString($body)
            ->build('PUT');

        $this->assertCallableThrowsApiProblem(
            $expectedApiProblem,
            fn () => $this->handler->handle($request)
        );
        $this->assertEmpty($this->commandBus->getRecordedCommands());
    }

    public function invalidBodyProvider(): array
    {
        return [
            'missing body' => [
                '',
                ApiProblem::bodyMissing(),
            ],
            'invalid syntax' => [
                '{{}',
                ApiProblem::bodyInvalidSyntax('JSON'),
            ],
            'missing measure and capacity' => [
                '{}',
                ApiProblem::bodyInvalidData(
                    new SchemaError('/', 'The required properties (measure, capacity) are missing')
                ),
            ],
            'unknown measure' => [
                '{"measure": "totalCapacity", "capacity": {"type": "unlimited"}}',
                ApiProblem::bodyInvalidData(
                    new SchemaError('/measure', 'The data should match one item from enum')
                ),
            ],
            'missing capacity type' => [
                '{"measure": "maxDailyCapacity", "capacity": {"maximum": 30}}',
                ApiProblem::bodyInvalidData(
                    new SchemaError('/capacity', 'The required properties (type) are missing')
                ),
            ],
            'unknown capacity type' => [
                '{"measure": "maxDailyCapacity", "capacity": {"type": "unknown"}}',
                ApiProblem::bodyInvalidData(
                    new SchemaError('/capacity/type', 'The data should match one item from enum')
                ),
            ],
            'limited without maximum' => [
                '{"measure": "maxDailyCapacity", "capacity": {"type": "limited"}}',
                ApiProblem::bodyInvalidData(
                    new SchemaError('/capacity', 'The required properties (maximum) are missing')
                ),
            ],
            'unlimited with maximum' => [
                '{"measure": "maxDailyCapacity", "capacity": {"type": "unlimited", "maximum": 30}}',
                ApiProblem::bodyInvalidData(
                    new SchemaError('/capacity', "Property 'maximum' is not allowed")
                ),
            ],
            'maximum of zero' => [
                '{"measure": "maxDailyCapacity", "capacity": {"type": "limited", "maximum": 0}}',
                ApiProblem::bodyInvalidData(
                    new SchemaError('/capacity/maximum', 'Number must be greater than or equal to 1')
                ),
            ],
            'maximum that is not an integer' => [
                '{"measure": "maxDailyCapacity", "capacity": {"type": "limited", "maximum": "30"}}',
                ApiProblem::bodyInvalidData(
                    new SchemaError('/capacity/maximum', 'The data (string) must match the type: integer')
                ),
            ],
        ];
    }

    /**
     * @test
     */
    public function it_throws_not_found_for_an_unknown_event(): void
    {
        $unknownEventId = 'c3a1a4d6-8a5e-4c8c-9b1a-1d2e3f4a5b6c';
        $request = $this->psr7RequestBuilder
            ->withRouteParameter('eventId', $unknownEventId)
            ->withJsonBodyFromArray(['measure' => 'maxDailyCapacity', 'capacity' => ['type' => 'unlimited']])
            ->build('PUT');

        $this->assertCallableThrowsApiProblem(
            ApiProblem::eventNotFound($unknownEventId),
            fn () => $this->handler->handle($request)
        );
        $this->assertEmpty($this->commandBus->getRecordedCommands());
    }

    /**
     * @test
     */
    public function it_throws_not_found_for_a_deleted_event(): void
    {
        $this->eventDocumentRepository->save(
            new JsonDocument(self::EVENT_ID, Json::encode(['@id' => self::EVENT_ID, 'workflowStatus' => 'DELETED']))
        );
        $request = $this->psr7RequestBuilder
            ->withRouteParameter('eventId', self::EVENT_ID)
            ->withJsonBodyFromArray(['measure' => 'maxDailyCapacity', 'capacity' => ['type' => 'unlimited']])
            ->build('PUT');

        $this->assertCallableThrowsApiProblem(
            ApiProblem::eventNotFound(self::EVENT_ID),
            fn () => $this->handler->handle($request)
        );
        $this->assertEmpty($this->commandBus->getRecordedCommands());
    }
}
