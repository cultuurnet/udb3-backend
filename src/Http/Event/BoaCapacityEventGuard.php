<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Http\Event;

use CultuurNet\UDB3\Http\ApiProblem\ApiProblem;
use CultuurNet\UDB3\Model\ValueObject\Moderation\WorkflowStatus;
use CultuurNet\UDB3\ReadModel\DocumentDoesNotExist;
use CultuurNet\UDB3\ReadModel\DocumentRepository;

final class BoaCapacityEventGuard
{
    public function __construct(private readonly DocumentRepository $eventDocumentRepository)
    {
    }

    /**
     * The BOA capacity lives in its own aggregate, so nothing else guarantees that the event exists. A deleted event
     * is treated as not found.
     */
    public function guardEventExists(string $eventId): void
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
