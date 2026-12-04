<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Http\Event;

use Broadway\CommandHandling\CommandBus;
use CultuurNet\UDB3\BoaCapacity\Commands\DeclareMaxDailyCapacity;
use CultuurNet\UDB3\Http\Request\Body\JsonSchemaLocator;
use CultuurNet\UDB3\Http\Request\Body\JsonSchemaValidatingRequestBodyParser;
use CultuurNet\UDB3\Http\Request\Body\RequestBodyParserFactory;
use CultuurNet\UDB3\Http\Request\RouteParameters;
use CultuurNet\UDB3\Http\Response\NoContentResponse;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use CultuurNet\UDB3\Model\ValueObject\Capacity\CapacityType;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class UpdateBoaCapacityRequestHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly CommandBus $commandBus,
        private readonly BoaCapacityEventGuard $eventGuard
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $eventId = (new RouteParameters($request))->getEventId();

        $this->eventGuard->guardEventExists($eventId);

        $parser = RequestBodyParserFactory::createBaseParser(
            new JsonSchemaValidatingRequestBodyParser(JsonSchemaLocator::EVENT_BOA_CAPACITY_PUT),
        );

        /** @var object $data */
        $data = $parser->parse($request)->getParsedBody();

        $capacity = CapacityType::from($data->capacity->type) === CapacityType::Limited
            ? Capacity::limited($data->capacity->maximum)
            : Capacity::unlimited();

        // The schema only allows maxDailyCapacity as measure for now.
        $this->commandBus->dispatch(new DeclareMaxDailyCapacity($eventId, $capacity));

        return new NoContentResponse();
    }
}
