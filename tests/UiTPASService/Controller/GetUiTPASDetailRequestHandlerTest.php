<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\UiTPASService\Controller;

use CultuurNet\UDB3\Http\Request\Psr7RequestBuilder;
use CultuurNet\UDB3\Http\Response\AssertJsonResponseTrait;
use CultuurNet\UDB3\Http\Response\JsonResponse;
use CultuurNet\UDB3\Iri\CallableIriGenerator;
use PHPUnit\Framework\TestCase;

final class GetUiTPASDetailRequestHandlerTest extends TestCase
{
    use AssertJsonResponseTrait;

    private GetUiTPASDetailRequestHandler $handler;

    public function setUp(): void
    {
        $this->handler = new GetUiTPASDetailRequestHandler(
            new CallableIriGenerator(
                fn (string $eventId) => 'http://uitpas.mock/uitpas/events/' . $eventId
            ),
            new CallableIriGenerator(
                fn (string $eventId) => 'http://uitpas.mock/uitpas/events/' . $eventId . '/card-systems/'
            )
        );
    }

    /**
     * @test
     */
    public function it_returns_uitpas_event_details(): void
    {
        $eventId = 'e2b91aab-b6e4-4b88-9883-8a4e653dc6e1';
        $expected = [
            '@id' => 'http://uitpas.mock/uitpas/events/e2b91aab-b6e4-4b88-9883-8a4e653dc6e1',
            'cardSystems' => 'http://uitpas.mock/uitpas/events/e2b91aab-b6e4-4b88-9883-8a4e653dc6e1/card-systems/',
        ];

        $request = (new Psr7RequestBuilder())
            ->withRouteParameter('eventId', $eventId)
            ->build('GET');

        $response = $this->handler->handle($request);

        $this->assertJsonResponse(
            new JsonResponse($expected),
            $response
        );
    }
}
