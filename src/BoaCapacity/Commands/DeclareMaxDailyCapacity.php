<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\BoaCapacity\Commands;

use CultuurNet\UDB3\Model\ValueObject\Capacity\Capacity;
use CultuurNet\UDB3\Role\ValueObjects\Permission;
use CultuurNet\UDB3\Security\AuthorizableCommand;

final class DeclareMaxDailyCapacity implements AuthorizableCommand
{
    public function __construct(
        public readonly string $eventId,
        public readonly Capacity $capacity
    ) {
    }

    public function getItemId(): string
    {
        return $this->eventId;
    }

    public function getPermission(): Permission
    {
        return Permission::aanbodBewerken();
    }
}
