<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\EventExport\Format\HTML\Uitpas\EventInfo;

final class EventInfo
{
    /**
     * @param string[] $promotions
     */
    public function __construct(
        private readonly bool $pointCollecting,
        private readonly array $promotions
    ) {
    }

    public function isPointCollecting(): bool
    {
        return $this->pointCollecting;
    }

    /**
     * @return string[]
     */
    public function getPromotions(): array
    {
        return $this->promotions;
    }
}
