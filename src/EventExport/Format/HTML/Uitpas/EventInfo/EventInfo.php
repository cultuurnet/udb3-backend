<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\EventExport\Format\HTML\Uitpas\EventInfo;

use CultuurNet\UDB3\EventExport\Format\HTML\Uitpas\Event\EventAdvantage;

class EventInfo
{
    /**
     * @var EventAdvantage[]
     */
    protected array $advantages;

    /**
     * @var string[]
     */
    protected array $promotions;

    /**
     * @param EventAdvantage[] $advantages
     * @param string[] $promotions
     */
    public function __construct(array $advantages, array $promotions)
    {
        $this->advantages = $advantages;
        $this->promotions = $promotions;
    }

    /**
     * @return EventAdvantage[]
     */
    public function getAdvantages(): array
    {
        return $this->advantages;
    }

    /**
     * @return string[]
     */
    public function getPromotions(): array
    {
        return $this->promotions;
    }
}
