<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Model\ValueObject\Capacity;

use InvalidArgumentException;

final class Capacity
{
    private function __construct(
        private readonly CapacityType $type,
        private readonly ?int $maximum
    ) {
        if ($maximum !== null && $maximum < 1) {
            throw new InvalidArgumentException('The maximum capacity should be at least 1.');
        }
    }

    public static function limited(int $maximum): self
    {
        return new self(CapacityType::Limited, $maximum);
    }

    public static function unlimited(): self
    {
        return new self(CapacityType::Unlimited, null);
    }

    public function getType(): CapacityType
    {
        return $this->type;
    }

    public function getMaximum(): ?int
    {
        return $this->maximum;
    }

    public function sameAs(Capacity $other): bool
    {
        return $this->type === $other->type && $this->maximum === $other->maximum;
    }
}
