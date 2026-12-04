<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Http\Event;

use Broadway\CommandHandling\CommandBus;
use CultuurNet\UDB3\BoaCapacity\Commands\DeclareMaxDailyCapacity;
use CultuurNet\UDB3\Http\ApiProblem\ApiProblem;
use CultuurNet\UDB3\Http\Request\Body\JsonSchemaLocator;
use CultuurNet\UDB3\Http\Request\Body\JsonSchemaValidatingRequestBodyParser;
use CultuurNet\UDB3\Http\Request\Body\RequestBodyParserFactory;
use CultuurNet\UDB3\Http\Request\RouteParameters;
use CultuurNet\UDB3\Http\Response\NoContentResponse;
use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use CultuurNet\UDB3\Model\ValueObject\Capacity\CapacityType;
use CultuurNet\UDB3\Model\ValueObject\Moderation\WorkflowStatus;
use CultuurNet\UDB3\ReadModel\DocumentDoesNotExist;
use CultuurNet\UDB3\ReadModel\DocumentRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class UpdateBoaCapacityRequestHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly CommandBus $commandBus,
        private readonly DocumentRepository $eventDocumentRepository
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $eventId = (new RouteParameters($request))->getEventId();

        $this->guardEventExists($eventId);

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

    /**
     * The BOA capacity lives in its own aggregate, so nothing else guarantees that the event exists. A deleted event
     * is treated as not found.
     */
    private function guardEventExists(string $eventId): void
    {
        try {
            $event = $this->eventDocumentRepository->fetch($eventId)->getBody();
        } catch (DocumentDoesNotExist) {
            throw ApiProblem::eventNotFound($eventId);
        }

        if (($event->workflowStatus ?? null) === WorkflowStatus::DELETED()->toString()) {
            throw ApiProblem::eventNotFound($eventId);
        }
    }
}
