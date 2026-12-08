<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Http\Event;

use Broadway\CommandHandling\Testing\TraceableCommandBus;
use CultuurNet\UDB3\BoaCapacity\Commands\ClearMaxDailyCapacity;
use CultuurNet\UDB3\Http\ApiProblem\ApiProblem;
use CultuurNet\UDB3\Http\ApiProblem\AssertApiProblemTrait;
use CultuurNet\UDB3\Http\Request\Psr7RequestBuilder;
use CultuurNet\UDB3\Json;
use CultuurNet\UDB3\ReadModel\InMemoryDocumentRepository;
use CultuurNet\UDB3\ReadModel\JsonDocument;
use PHPUnit\Framework\TestCase;

final class DeleteBoaMaxDailyCapacityRequestHandlerTest extends TestCase
{
    use AssertApiProblemTrait;

    private const EVENT_ID = '609a8214-51c9-48c0-903f-840a4f38852f';

    private TraceableCommandBus $commandBus;

    private InMemoryDocumentRepository $eventDocumentRepository;

    private DeleteBoaMaxDailyCapacityRequestHandler $handler;

    private Psr7RequestBuilder $psr7RequestBuilder;

    protected function setUp(): void
    {
        $this->commandBus = new TraceableCommandBus();
        $this->eventDocumentRepository = new InMemoryDocumentRepository();
        $this->eventDocumentRepository->save(
            new JsonDocument(self::EVENT_ID, Json::encode(['@id' => self::EVENT_ID, 'workflowStatus' => 'DRAFT']))
        );
        $this->handler = new DeleteBoaMaxDailyCapacityRequestHandler(
            $this->commandBus,
            new BoaCapacityEventGuard($this->eventDocumentRepository)
        );
        $this->psr7RequestBuilder = new Psr7RequestBuilder();
        $this->commandBus->record();
    }

    /**
     * @test
     */
    public function it_clears_the_max_daily_capacity(): void
    {
        $request = $this->psr7RequestBuilder
            ->withRouteParameter('eventId', self::EVENT_ID)
            ->build('DELETE');

        $response = $this->handler->handle($request);

        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEquals(
            [new ClearMaxDailyCapacity(self::EVENT_ID)],
            $this->commandBus->getRecordedCommands()
        );
    }

    /**
     * @test
     */
    public function it_throws_not_found_for_an_unknown_event(): void
    {
        $unknownEventId = 'c3a1a4d6-8a5e-4c8c-9b1a-1d2e3f4a5b6c';
        $request = $this->psr7RequestBuilder
            ->withRouteParameter('eventId', $unknownEventId)
            ->build('DELETE');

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
            ->build('DELETE');

        $this->assertCallableThrowsApiProblem(
            ApiProblem::eventNotFound(self::EVENT_ID),
            fn () => $this->handler->handle($request)
        );
        $this->assertEmpty($this->commandBus->getRecordedCommands());
    }
}
