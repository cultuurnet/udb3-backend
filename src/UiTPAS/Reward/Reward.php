<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\UiTPAS\Reward;

final class Reward
{
    public function __construct(
        private readonly string $title,
        private readonly int $points
    ) {
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getPoints(): int
    {
        return $this->points;
    }
}
