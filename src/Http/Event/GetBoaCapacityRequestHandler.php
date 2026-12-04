<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Http\Event;

use CultuurNet\UDB3\BoaCapacity\Readmodels\BoaCapacityReadRepository;
use CultuurNet\UDB3\Http\ApiProblem\ApiProblem;
use CultuurNet\UDB3\Http\Request\RouteParameters;
use CultuurNet\UDB3\Http\Response\JsonResponse;
use CultuurNet\UDB3\Http\Response\NoContentResponse;
use CultuurNet\UDB3\Model\ValueObject\Identity\Uuid;
use CultuurNet\UDB3\Role\ValueObjects\Permission;
use CultuurNet\UDB3\Security\Permission\PermissionVoter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class GetBoaCapacityRequestHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly BoaCapacityEventGuard $eventGuard,
        private readonly BoaCapacityReadRepository $boaCapacityReadRepository,
        private readonly PermissionVoter $permissionVoter,
        private readonly ?string $currentUserId
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $eventId = (new RouteParameters($request))->getEventId();

        $this->eventGuard->guardEventExists($eventId);

        if (!$this->permissionVoter->isAllowed(Permission::aanbodBewerken(), $eventId, $this->currentUserId)) {
            throw ApiProblem::forbidden(
                sprintf(
                    'User %s has no permission "%s" on resource %s',
                    $this->currentUserId,
                    Permission::aanbodBewerken()->toString(),
                    $eventId
                )
            );
        }

        $maxDailyCapacity = $this->boaCapacityReadRepository->find(new Uuid($eventId));
        if ($maxDailyCapacity === null) {
            return new NoContentResponse();
        }

        $capacity = ['type' => $maxDailyCapacity->getType()->value];
        if ($maxDailyCapacity->getMaximum() !== null) {
            $capacity['maximum'] = $maxDailyCapacity->getMaximum();
        }

        return new JsonResponse([
            'measure' => 'maxDailyCapacity',
            'capacity' => $capacity,
        ]);
    }
}
