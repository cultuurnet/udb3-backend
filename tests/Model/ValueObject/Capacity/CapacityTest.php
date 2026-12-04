<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Model\ValueObject\Capacity;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CapacityTest extends TestCase
{
    /**
     * @test
     */
    public function it_can_be_limited(): void
    {
        $capacity = Capacity::limited(30);

        $this->assertSame(CapacityType::Limited, $capacity->getType());
        $this->assertSame(30, $capacity->getMaximum());
    }

    /**
     * @test
     */
    public function it_can_be_unlimited(): void
    {
        $capacity = Capacity::unlimited();

        $this->assertSame(CapacityType::Unlimited, $capacity->getType());
        $this->assertNull($capacity->getMaximum());
    }

    /**
     * @test
     * @dataProvider invalidMaximumProvider
     */
    public function it_requires_a_maximum_of_at_least_one(int $maximum): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The maximum capacity should be at least 1.');

        Capacity::limited($maximum);
    }

    public function invalidMaximumProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
        ];
    }

    /**
     * @test
     */
    public function it_compares_type_and_maximum(): void
    {
        $this->assertTrue(Capacity::limited(30)->sameAs(Capacity::limited(30)));
        $this->assertTrue(Capacity::unlimited()->sameAs(Capacity::unlimited()));
        $this->assertFalse(Capacity::limited(30)->sameAs(Capacity::limited(31)));
        $this->assertFalse(Capacity::limited(30)->sameAs(Capacity::unlimited()));
    }
}
