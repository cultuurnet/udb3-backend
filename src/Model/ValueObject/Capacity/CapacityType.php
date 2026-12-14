<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Model\ValueObject\Capacity;

enum CapacityType: string
{
    case Limited = 'limited';
    case Unlimited = 'unlimited';
}
